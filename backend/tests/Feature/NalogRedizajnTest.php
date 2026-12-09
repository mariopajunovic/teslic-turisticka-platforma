<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Ad;
use App\Models\Admin;
use App\Models\Business;
use App\Models\ContentLink;
use App\Models\Event;
use App\Models\Story;
use App\Models\User;
use App\Notifications\AutorProfilModeracija;
use App\Notifications\ContentStatusChanged;
use App\Notifications\KorisnikLozinkaLink;
use App\Notifications\KorisnikNalogOdobren;
use App\Notifications\KorisnikVerifikacijaEmaila;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\KategorijeNaloga;
use Tests\TestCase;

class NalogRedizajnTest extends TestCase
{
    use RefreshDatabase, KategorijeNaloga;

    protected function korisnik(string $role = 'biznis', string $email = 'a@komteldoo.com'): User
    {
        return User::create(['name' => 'Vlasnik', 'email' => $email, 'password' => 'mario123', 'role' => $role, 'status' => 'aktivan']);
    }

    public function test_izmjena_objavljenog_oglasa_ide_na_cekanje_a_odobrenje_je_primjenjuje(): void
    {
        $u = $this->korisnik();
        $ad = Ad::create(['user_id' => $u->id, 'naslov' => ['sr' => 'Original'], 'status' => ContentStatus::Objavljeno, 'rok' => now()->addMonth()]);

        $this->actingAs($u)->put("/nalog/biznis/oglasi/{$ad->id}", [
            'naslov' => 'Novi naslov',
            'category_id' => $this->kategorijaId('oglasi'),
            'rok' => now()->addMonths(2)->format('Y-m-d'),
            'kontakt' => ['telefon' => '065 111'],
            'action' => 'posalji',
        ])->assertRedirect('/nalog/biznis/oglasi');

        $ad->refresh();
        $this->assertSame(ContentStatus::Objavljeno, $ad->status);
        $this->assertSame('Original', $ad->naslov);
        $this->assertSame('Novi naslov', $ad->pending['naslov']);

        $ad->primijeniPending();
        $ad->refresh();
        $this->assertSame('Novi naslov', $ad->naslov);
        $this->assertSame('065 111', $ad->kontakt['telefon']);
        $this->assertNull($ad->pending);
    }

    public function test_izmjena_objavljenog_dogadjaja_ne_skida_ga_sa_sajta(): void
    {
        $u = $this->korisnik();
        $e = Event::create(['user_id' => $u->id, 'naslov' => ['sr' => 'Koncert'], 'datum' => '2026-12-24', 'status' => ContentStatus::Objavljeno]);

        $this->actingAs($u)->put("/nalog/biznis/dogadjaji/{$e->id}", [
            'naslov' => 'Koncert hora',
            'category_id' => $this->kategorijaId('dogadjaj'),
            'datum' => '2026-12-24',
            'vrijeme' => '20:00',
            'lat' => 44.6,
            'lng' => 17.86,
            'action' => 'posalji',
        ])->assertRedirect('/nalog/biznis/dogadjaji');

        $e->refresh();
        $this->assertSame(ContentStatus::Objavljeno, $e->status);
        $this->assertSame('Koncert hora', $e->pending['naslov']);
    }

    public function test_prica_cuva_veze_i_naslovnu(): void
    {
        Storage::fake('public');
        $autor = $this->korisnik('autor');
        $biznis = new Business(['user_id' => null]);
        $biznis->setTranslations('naslov', ['sr' => 'Pekara']);
        $biznis->status = ContentStatus::Objavljeno;
        $biznis->save();

        $this->actingAs($autor)->post('/nalog/autor/price', [
            'naslov' => 'Priča o pekari',
            'category_id' => $this->kategorijaId('price'),
            'sadrzaj' => '<p>Tekst</p>',
            'veze' => ['biznis' => $biznis->id],
            'naslovna' => UploadedFile::fake()->image('n.jpg'),
            'action' => 'posalji',
        ])->assertRedirect('/nalog/autor/price');

        $s = Story::first();
        $this->assertSame($biznis->id, $s->veze()['biznis']);
        $this->assertCount(1, $s->getMedia('naslovna'));
        $this->assertSame(1, ContentLink::count());
    }

    public function test_postavke_mijenjaju_lozinku_samo_uz_trenutnu_i_snimaju_obavijesti(): void
    {
        $u = $this->korisnik();

        $this->actingAs($u)->put('/nalog/postavke', [
            'email' => $u->email,
            'password' => 'novaLozinka123',
            'password_confirmation' => 'novaLozinka123',
            'obavijesti_status' => false,
            'newsletter' => true,
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($u)->put('/nalog/postavke', [
            'email' => $u->email,
            'current_password' => 'mario123',
            'password' => 'novaLozinka123',
            'password_confirmation' => 'novaLozinka123',
            'obavijesti_status' => false,
            'newsletter' => true,
        ])->assertSessionHasNoErrors();

        $u->refresh();
        $this->assertTrue(Hash::check('novaLozinka123', $u->password));
        $this->assertFalse($u->obavijesti_status);
        $this->assertTrue($u->newsletter);
    }

    public function test_promjena_emaila_trazi_novu_potvrdu(): void
    {
        Notification::fake();
        $u = $this->korisnik();
        $u->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($u)->put('/nalog/postavke', ['email' => 'novi@komteldoo.com'])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertNull($u->fresh()->email_verified_at);
        Notification::assertSentTo($u, KorisnikVerifikacijaEmaila::class);
    }

    public function test_mediji_objavljenog_subjekta_idu_na_odobrenje(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $u = $this->korisnik();
        $b = new Business(['user_id' => $u->id]);
        $b->setTranslations('naslov', ['sr' => 'Pekara']);
        $b->status = ContentStatus::Objavljeno;
        $b->save();

        $this->actingAs($u)->post('/nalog/biznis/mediji', [
            'galerija' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect();

        $b->refresh();
        $this->assertCount(0, $b->getMedia('galerija'));
        $this->assertCount(2, $b->getMedia('galerija_pending'));
        $this->assertNotNull($b->pending);
    }

    public function test_redoslijed_galerije_samo_za_vlastite_fotografije(): void
    {
        Storage::fake('public');
        $u = $this->korisnik();
        $b = new Business(['user_id' => $u->id]);
        $b->setTranslations('naslov', ['sr' => 'Pekara']);
        $b->status = ContentStatus::Nacrt;
        $b->save();
        $m1 = $b->addMedia(UploadedFile::fake()->image('1.jpg'))->toMediaCollection('galerija');
        $m2 = $b->addMedia(UploadedFile::fake()->image('2.jpg'))->toMediaCollection('galerija');

        $drugi = $this->korisnik('biznis', 'b@komteldoo.com');
        $tudji = new Business(['user_id' => $drugi->id]);
        $tudji->setTranslations('naslov', ['sr' => 'Tuđi']);
        $tudji->status = ContentStatus::Nacrt;
        $tudji->save();
        $m3 = $tudji->addMedia(UploadedFile::fake()->image('3.jpg'))->toMediaCollection('galerija');

        $this->actingAs($u)->post('/nalog/biznis/profil/galerija/redoslijed', ['redoslijed' => [$m3->id, $m1->id]])->assertForbidden();
        $this->actingAs($u)->post('/nalog/biznis/profil/galerija/redoslijed', ['redoslijed' => [$m2->id, $m1->id]])->assertRedirect();

        $this->assertSame([$m2->id, $m1->id], $b->fresh()->getMedia('galerija')->pluck('id')->all());
    }

    public function test_odobren_nalog_dobija_mail(): void
    {
        Notification::fake();
        $u = User::create(['name' => 'Novi', 'email' => 'novi@komteldoo.com', 'password' => 'mario123', 'role' => 'biznis', 'status' => 'na_odobrenju']);
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@komteldoo.com', 'password' => 'mario123', 'is_super' => true]);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $this->actingAs($admin, 'admin')->post("/administracija/korisnici/{$u->id}/odobri")->assertRedirect();

        $this->assertSame('aktivan', $u->fresh()->status);
        Notification::assertSentTo($u, KorisnikNalogOdobren::class);
    }

    public function test_stranice_naloga_se_otvaraju(): void
    {
        $b = $this->korisnik();
        foreach (['pregled', 'profil', 'objave', 'oglasi', 'oglasi/novi', 'dogadjaji', 'dogadjaji/novi', 'mediji', 'postavke'] as $s) {
            $this->actingAs($b)->get("/nalog/biznis/{$s}")->assertOk();
        }

        $a = $this->korisnik('autor', 'autor@komteldoo.com');
        foreach (['pregled', 'price', 'nova-prica', 'profil', 'postavke'] as $s) {
            $this->actingAs($a)->get("/nalog/autor/{$s}")->assertOk();
        }

        $this->get('/nalog-na-odobrenju')->assertOk();
        $this->get('/nalog-blokiran')->assertOk();
    }

    protected function admin(): Admin
    {
        return Admin::where('email', 'admin2@komteldoo.com')->first() ?? tap(
            Admin::create(['name' => 'Admin', 'email' => 'admin2@komteldoo.com', 'password' => 'mario123', 'is_super' => true]),
            fn ($a) => $a->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP'),
        );
    }

    public function test_autorski_profil_ide_na_odobrenje_a_admin_ga_odobrava(): void
    {
        Notification::fake();
        Storage::fake('local');
        Storage::fake('public');
        $autor = $this->korisnik('autor');
        $autor->update(['bio' => 'Stara biografija']);

        $this->actingAs($autor)->post('/nalog/autor/profil', [
            'name' => 'Marko Đukić',
            'bio' => 'Nova biografija',
            'avatar' => UploadedFile::fake()->image('a.jpg'),
            'action' => 'posalji',
        ])->assertRedirect('/nalog/autor/profil');

        $autor->refresh();
        $this->assertSame('Stara biografija', $autor->bio);
        $this->assertCount(1, $autor->getMedia('avatar_pending'));

        $this->actingAs($this->admin(), 'admin')
            ->get("/administracija/korisnici/{$autor->id}")
            ->assertInertia(fn ($p) => $p->where('profilIzmjene.diff.1.novo', 'Nova biografija'));

        $this->actingAs($this->admin(), 'admin')->post("/administracija/korisnici/{$autor->id}/odobri-izmjene")->assertRedirect();

        $autor->refresh();
        $this->assertSame('Nova biografija', $autor->bio);
        $this->assertSame('Marko Đukić', $autor->name);
        $this->assertNull($autor->profil_pending);
        $this->assertCount(1, $autor->getMedia('avatar'));
        Notification::assertSentTo($autor, AutorProfilModeracija::class);
    }

    public function test_nacrt_profila_ne_ide_adminu_a_vracanje_cuva_razlog(): void
    {
        Notification::fake();
        $autor = $this->korisnik('autor');

        $this->actingAs($autor)->post('/nalog/autor/profil', ['name' => 'Marko', 'bio' => 'Nacrt', 'action' => 'nacrt']);
        $this->assertSame(0, \App\Support\AdminObavijesti::brojProfila());

        $this->actingAs($autor)->post('/nalog/autor/profil', ['name' => 'Marko', 'bio' => 'Poslano', 'action' => 'posalji']);
        $this->assertSame(1, \App\Support\AdminObavijesti::brojProfila());

        $this->actingAs($this->admin(), 'admin')
            ->post("/administracija/korisnici/{$autor->id}/vrati-izmjene", ['pending_reason' => 'Skrati biografiju'])
            ->assertRedirect();

        $this->assertSame('Skrati biografiju', $autor->fresh()->profil_pending_reason);
        $this->assertSame(0, \App\Support\AdminObavijesti::brojProfila());

        $this->actingAs($autor->fresh())->get('/nalog/autor/profil')
            ->assertInertia(fn ($p) => $p->where('profil.stanje', 'vraceno')->where('profil.bio', 'Poslano'));
    }

    public function test_logo_objavljenog_subjekta_se_prikazuje_i_odobrava(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $u = $this->korisnik();
        $b = new Business(['user_id' => $u->id]);
        $b->setTranslations('naslov', ['sr' => 'Pekara']);
        $b->status = ContentStatus::Objavljeno;
        $b->save();

        $this->actingAs($u)->post('/nalog/biznis/profil', [
            'naslov' => 'Pekara',
            'category_id' => $this->kategorijaId('domace'),
            'logo' => UploadedFile::fake()->image('logo.png'),
            'action' => 'posalji',
        ])->assertRedirect('/nalog/biznis/profil');

        $b->refresh();
        $this->assertCount(1, $b->getMedia('logo_pending'));

        $url = null;
        $this->actingAs($u)->get('/nalog/biznis/profil')
            ->assertInertia(function ($p) use (&$url) {
                $url = $p->toArray()['props']['objava']['logo'];

                return $p;
            });
        $this->assertNotNull($url);
        $this->get(parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY))->assertOk();

        $b->primijeniPending();
        $this->assertCount(1, $b->fresh()->getMedia('logo'));
        $this->assertCount(0, $b->fresh()->getMedia('logo_pending'));
    }

    public function test_zaboravljena_lozinka_salje_link_a_nepoznat_email_ne_otkriva_nista(): void
    {
        Notification::fake();
        $u = $this->korisnik();

        $this->post('/forgot-password', ['email' => $u->email])->assertSessionHasNoErrors()->assertSessionHas('status');
        Notification::assertSentTo($u, KorisnikLozinkaLink::class);

        $this->post('/forgot-password', ['email' => 'nepostojeci@komteldoo.com'])->assertSessionHasNoErrors()->assertSessionHas('status');
    }

    public function test_vracen_sadrzaj_pokazuje_razlog_a_slanje_ga_brise(): void
    {
        Notification::fake();
        $u = $this->korisnik();
        $e = Event::create(['user_id' => $u->id, 'naslov' => ['sr' => 'Koncert'], 'datum' => '2026-12-24', 'status' => ContentStatus::Poslano]);
        app(\App\Services\ContentWorkflow::class)->returnForRevision($e, 'Dodaj plakat');

        $this->actingAs($u)->get('/nalog/biznis/objave')
            ->assertInertia(fn ($p) => $p->where('objave.0.reason', 'Dodaj plakat')->where('objave.0.reasonTip', 'vraceno')->where('objave.0.stanje', 'paznja'));

        $this->actingAs($u)->put("/nalog/biznis/dogadjaji/{$e->id}", [
            'naslov' => 'Koncert',
            'category_id' => $this->kategorijaId('dogadjaj'),
            'datum' => '2026-12-24',
            'action' => 'posalji',
        ])->assertRedirect();

        $this->assertNull($e->fresh()->rejection_reason);
        $this->assertSame(ContentStatus::Poslano, $e->fresh()->status);
    }

    public function test_odobrene_izmjene_salju_mail_vlasniku(): void
    {
        Notification::fake();
        $u = $this->korisnik();
        $ad = Ad::create(['user_id' => $u->id, 'naslov' => ['sr' => 'Posao'], 'status' => ContentStatus::Objavljeno, 'pending' => ['naslov' => 'Novi posao']]);

        $this->actingAs($this->admin(), 'admin')->post("/administracija/oglasi/{$ad->id}/odobri-izmjene")->assertRedirect();

        $this->assertSame('Novi posao', $ad->fresh()->naslov);
        Notification::assertSentTo($u, ContentStatusChanged::class, fn ($n) => $n->izmjene === true);
    }
}
