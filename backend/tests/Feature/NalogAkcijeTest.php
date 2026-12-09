<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Admin;
use App\Models\Ad;
use App\Models\Business;
use App\Models\Event;
use App\Models\Story;
use App\Models\User;
use App\Notifications\ContentStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NalogAkcijeTest extends TestCase
{
    use RefreshDatabase;

    protected function korisnik(string $role = 'biznis', string $email = 'a@komteldoo.com', string $status = 'aktivan'): User
    {
        return User::create(['name' => 'Vlasnik', 'email' => $email, 'password' => 'mario123', 'role' => $role, 'status' => $status]);
    }

    protected function biznis(User $u, ContentStatus $status = ContentStatus::Nacrt): Business
    {
        $b = new Business(['user_id' => $u->id]);
        $b->setTranslations('naslov', ['sr' => 'Pekara '.uniqid()]);
        $b->status = $status;
        $b->save();

        return $b;
    }

    public function test_vlasnik_brise_svoj_sadrzaj_a_tudji_ne_moze(): void
    {
        $vlasnik = $this->korisnik();
        $drugi = $this->korisnik('biznis', 'b@komteldoo.com');

        $biznis = $this->biznis($vlasnik);
        $oglas = Ad::create(['user_id' => $vlasnik->id, 'naslov' => ['sr' => 'Oglas'], 'status' => ContentStatus::Nacrt]);
        $dogadjaj = Event::create(['user_id' => $vlasnik->id, 'naslov' => ['sr' => 'Koncert'], 'datum' => '2026-08-01', 'status' => ContentStatus::Nacrt]);

        foreach (["/nalog/biznis/objave/{$biznis->id}", "/nalog/biznis/oglasi/{$oglas->id}", "/nalog/biznis/dogadjaji/{$dogadjaj->id}"] as $url) {
            $this->actingAs($drugi)->delete($url)->assertForbidden();
            $this->actingAs($vlasnik)->delete($url)->assertRedirect();
        }

        $this->assertSame(0, Business::count() + Ad::count() + Event::count());
    }

    public function test_autor_brise_svoju_pricu(): void
    {
        $autor = $this->korisnik('autor');
        $prica = Story::create(['user_id' => $autor->id, 'naslov' => ['sr' => 'Priča'], 'status' => ContentStatus::Nacrt]);

        $this->actingAs($this->korisnik('autor', 'b@komteldoo.com'))->delete("/nalog/autor/price/{$prica->id}")->assertForbidden();
        $this->actingAs($autor)->delete("/nalog/autor/price/{$prica->id}")->assertRedirect('/nalog/autor/price');

        $this->assertSame(0, Story::count());
    }

    public function test_lista_salje_url_za_brisanje(): void
    {
        $u = $this->korisnik();
        $b = $this->biznis($u);

        $this->actingAs($u)->get('/nalog/biznis/objave')
            ->assertInertia(fn ($p) => $p->where('objave.0.deleteUrl', "/nalog/biznis/objave/{$b->id}"));
    }

    public function test_blokiran_korisnik_sa_aktivnom_sesijom_biva_odjavljen(): void
    {
        $u = $this->korisnik();
        $this->actingAs($u);
        $u->update(['status' => 'blokiran']);

        $this->get('/nalog/biznis/objave')->assertRedirect('/nalog-blokiran');
        $this->assertGuest();
    }

    public function test_odobrenje_salje_tacno_jedan_mail(): void
    {
        Notification::fake();
        $u = $this->korisnik();
        $b = $this->biznis($u, ContentStatus::Poslano);

        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@komteldoo.com', 'password' => 'mario123', 'is_super' => true]);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        $this->actingAs($admin, 'admin')->post("/administracija/biznisi/{$b->id}/odobri")->assertRedirect();

        Notification::assertSentToTimes($u, ContentStatusChanged::class, 1);
    }
}
