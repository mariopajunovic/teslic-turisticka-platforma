<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Notifications\OrgSadrzajNaOdobrenju;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BiznisDogadjajTest extends TestCase
{
    use RefreshDatabase;

    protected function biznis(string $email = 'biznis@komteldoo.com'): User
    {
        return User::create([
            'name' => 'Vlasnik',
            'email' => $email,
            'password' => 'mario123',
            'role' => 'biznis',
            'status' => 'aktivan',
        ]);
    }

    protected function vrsta(): Category
    {
        return Category::create(['key' => 'manifestacije-'.uniqid(), 'label' => 'Manifestacije', 'type' => 'dogadjaj', 'color' => '#0E8275']);
    }

    public function test_biznis_kreira_dogadjaj_i_salje_na_odobrenje(): void
    {
        $s = app(SiteSettings::class);
        $s->kontakt_email = 'org@teslic.ba';
        $s->save();
        Notification::fake();

        $u = $this->biznis();

        $this->actingAs($u)->post('/nalog/biznis/dogadjaji', [
            'naslov' => 'Muzika uživo - petak',
            'datum' => '2026-08-01',
            'vrijeme' => '20:00',
            'lokacija' => 'Restoran Borje',
            'category_id' => $this->vrsta()->id,
            'action' => 'posalji',
        ])->assertRedirect('/nalog/biznis/dogadjaji');

        $event = Event::first();
        $this->assertNotNull($event);
        $this->assertSame($u->id, $event->user_id);
        $this->assertSame(ContentStatus::Poslano, $event->status);
        $this->assertSame('Muzika uživo - petak', $event->naslov);

        Notification::assertSentOnDemand(OrgSadrzajNaOdobrenju::class);
    }

    public function test_nacrt_dogadjaja_ne_salje_notifikaciju(): void
    {
        Notification::fake();
        $u = $this->biznis();

        $this->actingAs($u)->post('/nalog/biznis/dogadjaji', [
            'naslov' => 'Nacrt',
            'datum' => '2026-08-01',
            'action' => 'nacrt',
        ])->assertRedirect();

        $this->assertSame(ContentStatus::Nacrt, Event::first()->status);
        Notification::assertNothingSent();
    }

    public function test_biznis_ne_moze_urediti_tudji_dogadjaj(): void
    {
        $vlasnik = $this->biznis('a@komteldoo.com');
        $drugi = $this->biznis('b@komteldoo.com');

        $event = Event::create([
            'user_id' => $vlasnik->id,
            'naslov' => ['sr' => 'Tuđi'],
            'datum' => '2026-08-01',
            'status' => ContentStatus::Nacrt,
        ]);

        $this->actingAs($drugi)->get("/nalog/biznis/dogadjaji/{$event->id}/uredi")->assertForbidden();
    }

    public function test_slanje_na_odobrenje_trazi_vrstu_dogadjaja(): void
    {
        $this->actingAs($this->biznis())->post('/nalog/biznis/dogadjaji', [
            'naslov' => 'Bez vrste',
            'datum' => '2026-08-01',
            'action' => 'posalji',
        ])->assertSessionHasErrors('category_id');

        $this->assertSame(0, Event::count());
    }

    public function test_biznis_dodaje_naslovnu_i_galeriju_pri_izmjeni(): void
    {
        Storage::fake('public');
        $u = $this->biznis();
        $event = Event::create(['user_id' => $u->id, 'naslov' => ['sr' => 'Koncert'], 'datum' => '2026-08-01', 'status' => ContentStatus::Nacrt]);

        $this->actingAs($u)->put("/nalog/biznis/dogadjaji/{$event->id}", [
            'naslov' => 'Koncert',
            'datum' => '2026-08-01',
            'action' => 'nacrt',
            'naslovna' => UploadedFile::fake()->image('plakat.jpg'),
            'galerija' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertRedirect('/nalog/biznis/dogadjaji');

        $event->refresh();
        $this->assertCount(1, $event->getMedia('naslovna'));
        $this->assertCount(2, $event->getMedia('galerija'));
    }

    public function test_biznis_ne_moze_obrisati_tudju_sliku_dogadjaja(): void
    {
        Storage::fake('public');
        $vlasnik = $this->biznis('a@komteldoo.com');
        $event = Event::create(['user_id' => $vlasnik->id, 'naslov' => ['sr' => 'Tuđi'], 'datum' => '2026-08-01', 'status' => ContentStatus::Nacrt]);
        $media = $event->addMedia(UploadedFile::fake()->image('x.jpg'))->toMediaCollection('galerija');

        $this->actingAs($this->biznis('b@komteldoo.com'))
            ->delete("/nalog/biznis/dogadjaji/medij/{$media->id}")
            ->assertForbidden();

        $this->actingAs($vlasnik)->delete("/nalog/biznis/dogadjaji/medij/{$media->id}")->assertRedirect();
        $this->assertCount(0, $event->fresh()->getMedia('galerija'));
    }
}
