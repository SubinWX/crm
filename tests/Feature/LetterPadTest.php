<?php

namespace Tests\Feature;

use App\Livewire\EmailTools\LetterPad;
use App\Models\Setting;
use App\Models\User;
use App\Support\Letterhead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Email Tools → Letter Pad: the agency's letter page as a PDF, in four designs. */
class LetterPadTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;

    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->superAdmin()->create();
        $this->staff = User::factory()->create();
        Setting::put('company_name', 'Acme Digital');
        Setting::put('company_phone', '+91 98765 43210');
        Setting::put('company_email', 'hello@acme.example');
        Setting::put('company_address', "2nd Floor, Trade Centre\nMG Road, Kochi");
    }

    public function test_everyone_can_open_the_letter_pad_and_get_each_design_as_a_pdf(): void
    {
        $this->get(route('letter-pad'))->assertRedirect(route('login'));
        $this->get(route('letter-pad.pdf'))->assertRedirect(route('login'));

        $this->actingAs($this->staff)->get(route('letter-pad'))->assertOk()->assertSee('Letter Pad')
            ->assertSee('Bold band')->assertSee('Corner accents')->assertSee('Dark slant')->assertSee('Clean line')
            ->assertSee('Download blank PDF')->assertDontSee('Customise');

        foreach (array_keys(Letterhead::DESIGNS) as $design) {
            $response = $this->get(route('letter-pad.pdf', ['design' => $design]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
        // A made-up design name falls back to the default instead of failing.
        $this->get(route('letter-pad.pdf', ['design' => '../../etc']))->assertOk();
        $this->assertSame('band', Letterhead::design('nonsense'));

        // The company details fill the page until the letter pad has its own.
        $this->assertSame(['name' => 'Acme Digital', 'tagline' => '', 'phone' => '+91 98765 43210', 'email' => 'hello@acme.example', 'website' => '', 'address' => '2nd Floor, Trade Centre, MG Road, Kochi'], Letterhead::details());
        $html = view('pdf.letterhead', ['design' => 'corner', 'details' => Letterhead::details(), 'letter' => Letterhead::cleanLetter([]), 'primary' => Letterhead::primary(), 'secondary' => Letterhead::secondary()])->render();
        $this->assertStringContainsString('hello@acme.example', $html);
        $this->assertStringContainsString('2nd Floor, Trade Centre, MG Road, Kochi', $html);
    }

    public function test_a_letter_can_be_typed_previewed_and_downloaded_without_being_stored(): void
    {
        $page = Livewire::actingAs($this->staff)->test(LetterPad::class)->assertSet('design', 'band')
            ->call('choose', 'slant')->assertSet('design', 'slant')->call('choose', 'nonsense')->assertSet('design', 'band')
            ->call('choose', 'minimal');

        // The blank letter pad downloads as a PDF named after the design.
        $page->call('download')->assertFileDownloaded('letter-pad-minimal.pdf');

        $page->set('letter.body', str_repeat('x', 40001))->call('preview')->assertHasErrors('letter.body');
        $page->call('fillToday')->set('letter.recipient', "Mr Anil Kumar\nKerala Traders")->set('letter.subject', 'Subject: Website renewal / 2027?')
            ->set('letter.body', '<div>Dear Anil,<br><br>Thank you <strong>very</strong> much.<script>alert(1)</script></div><ul><li>Hosting</li></ul>')->set('letter.closing', "Yours sincerely,\nRavi")
            ->call('preview')->assertHasNoErrors()->assertSee('letter=1', false);
        $this->assertSame('Subject: Website renewal / 2027?', session(LetterPad::SESSION_KEY)['subject']);

        $response = $this->get(route('letter-pad.pdf', ['design' => 'minimal', 'letter' => 1]))->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        // The downloaded letter is named after its subject; without one, after the design.
        $page->call('download', true)->assertFileDownloaded('Website renewal 2027.pdf');
        $this->assertSame('letter-pad-minimal-letter.pdf', Letterhead::fileName('minimal', ['body' => 'Hello']));
        $this->assertSame('letter-pad-minimal-letter.pdf', Letterhead::fileName('minimal', ['subject' => '../..//']));
        $this->assertSame('നോട്ടീസ് 12.pdf', Letterhead::fileName('band', ['subject' => 'Re: നോട്ടീസ് 12']));

        // Formatting from the editor is kept; anything that could run is removed; other fields print as plain text.
        $html = view('pdf.letterhead', ['design' => 'band', 'details' => Letterhead::details(), 'letter' => session(LetterPad::SESSION_KEY), 'primary' => '#aa0000', 'secondary' => '#111111'])->render();
        $this->assertStringContainsString('Thank you <strong>very</strong> much.', $html);
        $this->assertStringContainsString('<li>Hosting</li>', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringContainsString('Mr Anil Kumar<br />', $html);

        $page->call('clearLetter')->assertSet('letter.body', '')->assertSee('letter=0', false);
        $this->assertNull(session(LetterPad::SESSION_KEY));
    }

    public function test_only_super_admins_customise_the_details_and_colours(): void
    {
        Livewire::actingAs($this->staff)->test(LetterPad::class)->call('setTab', 'customise')->assertSet('tab', 'letter')
            ->set('form.company_name', 'Hacked Ltd')->call('save')->assertForbidden();
        $this->assertSame('Acme Digital', Letterhead::details()['name']);

        $page = Livewire::actingAs($this->admin)->test(LetterPad::class)->assertSee('Customise')->call('setTab', 'customise')->assertSet('tab', 'customise')->assertSee('Details and colours');
        $page->set('form.email', 'not-an-email')->set('form.primary_color', 'red')->call('save')->assertHasErrors(['form.email', 'form.primary_color']);

        $page->call('choose', 'corner')->set('form.company_name', 'Acme Studio')->set('form.tagline', 'Your trusted digital partner')->set('form.email', 'studio@acme.example')
            ->set('form.website', 'www.acme.example')->set('form.address', 'Calicut, Kerala')->set('form.primary_color', '#D63A3A')->set('form.secondary_color', '#1E3A8A')
            ->set('form.show_logo', '0')->call('save')->assertHasNoErrors();
        Setting::flush();

        $this->assertSame('corner', Letterhead::design());
        $this->assertSame(['#d63a3a', '#1e3a8a'], [Letterhead::primary(), Letterhead::secondary()]);
        $this->assertSame(['Acme Studio', 'Your trusted digital partner', '+91 98765 43210', 'studio@acme.example', 'www.acme.example', 'Calicut, Kerala'], array_values(Letterhead::details()));
        $this->assertNull(Letterhead::logo(60, 20));
        $this->assertStringContainsString("fill='#d63a3a'", Letterhead::artwork('corner'));
        $this->assertStringContainsString("fill='#1e3a8a'", Letterhead::artwork('corner'));

        // Staff now start on the chosen design with the new details.
        Livewire::actingAs($this->staff)->test(LetterPad::class)->assertSet('design', 'corner');
        $this->actingAs($this->staff)->get(route('letter-pad.pdf'))->assertOk();

        // Resetting a colour goes back to the default.
        Livewire::actingAs($this->admin)->test(LetterPad::class)->call('resetColour', 'secondary_color')->call('save')->assertHasNoErrors();
        Setting::flush();
        $this->assertSame(Letterhead::DEFAULT_SECONDARY, Letterhead::secondary());
    }
}
