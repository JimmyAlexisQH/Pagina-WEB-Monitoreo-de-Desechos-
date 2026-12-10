<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrototypeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_always_creates_a_citizen_account(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Ciudadana de prueba',
            'email' => 'persona@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', ['email' => 'persona@example.test', 'role' => 'citizen']);
    }

    public function test_authentication_and_citizen_report_form_views_render(): void
    {
        $this->get(route('home'))->assertOk();
        $loginPage = $this->get(route('login'))->assertOk()->assertSee('data-theme-toggle', false);
        $loginPage->assertSee('Volver al inicio')->assertSee(route('home'), false);
        $registerPage = $this->get(route('register'))->assertOk();
        $registerPage->assertSee('Volver al inicio')->assertSee(route('home'), false);

        $citizen = User::factory()->create(['role' => 'citizen']);
        Category::create(['name' => 'Demostración']);

        $this->actingAs($citizen)->get(route('reports.create'))
            ->assertOk()
            ->assertSee('TuAlerta')
            ->assertSee('data-map-mode="picker"', false)
            ->assertSee('data-picker-latitude', false)
            ->assertSee('data-map-locate', false)
            ->assertSee('data-location-confirm', false)
            ->assertSee('data-location-confirmation', false)
            ->assertSee('map-picker-crosshair', false)
            ->assertSee('id="location-label"', false)
            ->assertSee('data-reverse-geocode-status', false)
            ->assertSee('data-reverse-geocode-components', false)
            ->assertSee('data-reverse-geocode-apply', false)
            ->assertSee('se enviarán únicamente sus coordenadas a MapTiler')
            ->assertSee('Mueve el mapa para colocar la cruz sobre el lugar')
            ->assertSee('Tomar fotografía')
            ->assertSee('Seleccionar de galería')
            ->assertSee('data-camera-capture', false)
            ->assertSee('data-photo-previews', false);
    }

    public function test_system_alerts_are_dismissible_and_native_select_options_have_theme_colors(): void
    {
        $this->withSession(['status' => 'Mensaje de prueba'])
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Mensaje del sistema')
            ->assertSee('Mensaje de prueba')
            ->assertSee('data-auto-dismiss="8000"', false)
            ->assertSee('data-alert-dismiss', false);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'no-es-correo',
            'password' => '',
        ])->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Revisa estos datos')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-label="Cerrar errores"', false);

        $styles = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('html.dark select option, html.dark select optgroup', $styles);
        $this->assertStringContainsString('background-color: #181818; color: #FFFFFF;', $styles);

        $script = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("closeButton?.addEventListener('click', dismiss)", $script);
        $this->assertStringContainsString('!alert.contains(document.activeElement)', $script);
    }

    public function test_header_navigation_is_role_aware_and_notifications_are_an_explicit_placeholder(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('home'), false)
            ->assertSee(route('public.reports'), false)
            ->assertSee(route('public.map'), false);

        $citizen = User::factory()->create(['role' => 'citizen']);
        $citizenPage = $this->actingAs($citizen)->get(route('dashboard'))->assertOk()
            ->assertSee(route('reports.create'), false)
            ->assertSee(route('public.map'), false)
            ->assertSee('Las notificaciones aún no están disponibles.');
        $citizenPage->assertDontSee(route('admin.users'), false)->assertDontSee(route('reports.map'), false);

        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $staffPage = $this->actingAs($staff)->get(route('dashboard'))->assertOk()
            ->assertSee(route('reports.map'), false)
            ->assertSee('Las notificaciones aún no están disponibles.');
        $staffPage->assertDontSee(route('admin.reports.map'), false)->assertDontSee(route('admin.users'), false);

        $admin = User::factory()->create(['role' => 'admin']);
        $adminPage = $this->actingAs($admin)->get(route('dashboard'))->assertOk()
            ->assertSee(route('admin.reports.map'), false)
            ->assertSee(route('admin.users'), false)
            ->assertSee(route('admin.activity'), false)
            ->assertSee('Las notificaciones aún no están disponibles.');
        $adminPage->assertDontSee(route('reports.create'), false);
    }

    public function test_all_three_maps_receive_maptiler_config_and_keep_leaflet_fallback_available(): void
    {
        $tileUrl = 'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key=automated-test-key';
        $maptilerKey = 'test-maptiler-key-not-secret';
        config([
            'maps.carto_tile_url' => $tileUrl,
            'maps.maptiler_api_key' => $maptilerKey,
            'maps.maptiler_map_style' => 'streets-v4',
        ]);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        Category::create(['name' => 'Categoría para teselas']);

        $mapAttribute = 'data-map-tile-url="'.$tileUrl.'"';
        $maptilerAttributes = 'data-maptiler-key="'.$maptilerKey.'" data-map-style="streets-v4"';
        $this->actingAs($citizen)->get(route('reports.create'))->assertOk()->assertSee($mapAttribute, false)->assertSee($maptilerAttributes, false);
        $this->get(route('public.map'))->assertOk()->assertSee($mapAttribute, false)->assertSee($maptilerAttributes, false);
        $this->actingAs($admin)->get(route('reports.map'))->assertOk()->assertSee($mapAttribute, false)->assertSee($maptilerAttributes, false);
        $this->actingAs($admin)->get(route('admin.reports.map'))->assertOk()->assertSee($mapAttribute, false)->assertSee($maptilerAttributes, false);
        $this->actingAs($staff)->get(route('reports.map'))->assertOk()->assertSee($mapAttribute, false)->assertSee($maptilerAttributes, false);

        $mapTilerScript = file_get_contents(resource_path('js/maptiler.js'));
        $legacyMapScript = file_get_contents(resource_path('js/map.js'));
        $appScript = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString('new MapTilerMap', $mapTilerScript);
        $this->assertStringContainsString('streets-v4', $mapTilerScript);
        $this->assertStringContainsString('config.telemetry = false', $mapTilerScript);
        $this->assertStringNotContainsString('console.log', $mapTilerScript);
        $this->assertStringContainsString('map.setStyle(requestedStyle)', $mapTilerScript);
        $this->assertStringContainsString("map.on('click'", $mapTilerScript);
        $this->assertStringContainsString("updatePickerSelection(event.lngLat.lat, event.lngLat.lng, { source: 'manual' })", $mapTilerScript);
        $this->assertStringContainsString("map.on('moveend'", $mapTilerScript);
        $this->assertStringContainsString("source: 'map-center'", $mapTilerScript);
        $this->assertStringContainsString('locationConfirmed', $mapTilerScript);
        $this->assertStringContainsString("reportForm?.querySelector('[data-picker-latitude]')", $mapTilerScript);
        $this->assertStringContainsString("reportForm?.querySelector('[data-picker-longitude]')", $mapTilerScript);
        $this->assertStringContainsString("referrerPolicy: 'strict-origin-when-cross-origin'", $mapTilerScript);
        $this->assertStringNotContainsString("referrerPolicy: 'no-referrer'", $mapTilerScript);
        $this->assertStringContainsString('makeAccuracyFeature', $mapTilerScript);
        $this->assertStringContainsString("selectedMarker.on('dragend'", $mapTilerScript);
        $this->assertStringContainsString('navigator.geolocation.getCurrentPosition', $mapTilerScript);
        $this->assertStringContainsString('api.maptiler.com/geocoding/', $mapTilerScript);
        $this->assertStringContainsString("setReverseGeocodeStatus('Buscando dirección...')", $mapTilerScript);
        $this->assertStringContainsString("setReverseGeocodeStatus('Dirección encontrada. Puedes editarla manualmente.')", $mapTilerScript);
        $this->assertStringContainsString('componentsFromFeature', $mapTilerScript);
        $this->assertStringContainsString('resolvedReverseGeocodeKey', $mapTilerScript);
        $this->assertStringContainsString('eco-map-picker-marker--confirmed', $mapTilerScript);
        $this->assertStringContainsString("language: 'es'", $mapTilerScript);
        $this->assertStringContainsString('new AbortController()', $mapTilerScript);
        $this->assertStringContainsString('addressWasManuallyEdited', $mapTilerScript);
        $this->assertStringContainsString('pendingReverseGeocodeAddress', $mapTilerScript);
        $this->assertStringContainsString('place_name', $mapTilerScript);
        $this->assertStringNotContainsString('console.log', $mapTilerScript);
        $this->assertStringContainsString('L.tileLayer(tileUrl', $legacyMapScript);
        $this->assertStringContainsString("map.on('moveend'", $legacyMapScript);
        $this->assertStringContainsString('data-location-confirm', $legacyMapScript);
        $this->assertStringContainsString("reportForm?.querySelector('[data-picker-latitude]')", $legacyMapScript);
        $this->assertStringContainsString("reportForm?.querySelector('[data-picker-longitude]')", $legacyMapScript);
        $this->assertStringContainsString("import('./maptiler')", $appScript);
        $this->assertStringContainsString("import('./map')", $appScript);
    }

    public function test_public_map_only_exposes_approximately_generalized_safe_points(): void
    {
        $citizen = User::factory()->create(['name' => 'Persona privada de prueba', 'role' => 'citizen']);
        $otherCitizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Categoría de mapa']);
        $visible = $this->makeReport($citizen, $category, 'Título privado del reporte');
        $visible->update(['latitude' => 12.345678, 'longitude' => 65.432198]);
        $hidden = $this->makeReport($citizen, $category, 'Reporte oculto ficticio');
        $hidden->update(['latitude' => 12.345678, 'longitude' => 65.432198, 'is_hidden' => true]);
        $other = $this->makeReport($otherCitizen, $category, 'Reporte de otra persona');
        $other->update(['latitude' => 12.345678, 'longitude' => 65.432198]);

        $response = $this->get(route('public.map'))
            ->assertOk()
            ->assertSee('data-map-scope="public"', false)
            ->assertSee('data-filter-category', false)
            ->assertSee('data-filter-status', false)
            ->assertSee('aproximadamente 1 km')
            ->assertSee('Categoría de mapa')
            ->assertDontSee('Título privado del reporte')
            ->assertDontSee('Persona privada de prueba')
            ->assertDontSee('Reporte oculto ficticio')
            ->assertDontSee('Reporte de otra persona')
            ->assertDontSee('12.345678')
            ->assertDontSee('65.432198');

        preg_match('/<script type="application\/json" data-map-points>(.*?)<\/script>/s', $response->getContent(), $matches);
        $points = json_decode($matches[1] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $points);
        foreach ($points as $point) {
            $this->assertArrayNotHasKey('id', $point);
            $this->assertArrayNotHasKey('title', $point);
            $this->assertArrayHasKey('longitude', $point);
            $this->assertNotEquals(12.345678, $point['latitude']);
            $this->assertNotEquals(65.432198, $point['longitude']);
            $this->assertLessThan(0.005, abs(12.345678 - $point['latitude']));
            $this->assertLessThan(0.005, abs(65.432198 - $point['longitude']));
        }
    }

    public function test_internal_maps_are_scoped_to_admin_and_assigned_staff(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $otherStaff = User::factory()->create(['role' => 'environmental_staff']);
        $category = Category::create(['name' => 'Categoría de mapa']);
        $assigned = $this->makeReport($citizen, $category, 'Reporte asignado de prueba', $staff);
        $assigned->update(['latitude' => 12.345678, 'longitude' => 65.432198]);
        $unassigned = $this->makeReport($citizen, $category, 'Reporte de otro trabajador', $otherStaff);
        $unassigned->update(['latitude' => 12.765432, 'longitude' => 65.987654]);

        $staffResponse = $this->actingAs($staff)->get(route('reports.map').'?report='.$unassigned->id)
            ->assertOk()
            ->assertSee('Reporte asignado de prueba')
            ->assertSee('12.345678')
            ->assertDontSee('Reporte de otro trabajador')
            ->assertDontSee('65.987654')
            ->assertSee('data-filter-status', false);

        $this->assertStringContainsString(route('reports.show', $assigned), $staffResponse->getContent());
        $this->actingAs($citizen)->get(route('reports.map'))->assertForbidden();
        $this->actingAs($admin)->get(route('reports.map'))
            ->assertOk()
            ->assertSee('Reporte asignado de prueba')
            ->assertSee('Reporte de otro trabajador')
            ->assertSee('data-filter-from', false)
            ->assertSee('data-filter-to', false);
    }

    public function test_admin_general_map_includes_all_live_reports_but_no_citizen_identity(): void
    {
        $admin = User::factory()->create(['name' => 'Admin de mapa', 'role' => 'admin']);
        $citizen = User::factory()->create(['name' => 'Identidad que no debe salir', 'email' => 'privado@example.test', 'role' => 'citizen']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $category = Category::create(['name' => 'Categoría general']);

        $located = $this->makeReport($citizen, $category, 'Título privado no debe salir', $staff);
        $located->update(['status' => 'resolved', 'is_hidden' => true, 'latitude' => -13.30, 'longitude' => -72.11]);
        $withoutCoordinates = $this->makeReport($citizen, $category, 'Otro título privado');
        $withoutCoordinates->update(['status' => 'not_procedent', 'latitude' => null, 'longitude' => null]);
        $deleted = $this->makeReport($citizen, $category, 'Reporte eliminado');
        $deleted->delete();

        $this->actingAs($citizen)->get(route('admin.reports.map'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.reports.map'))->assertForbidden();

        $response = $this->actingAs($admin)->get(route('admin.reports.map'))->assertOk()
            ->assertSee('data-map-scope="admin"', false)
            ->assertSee('Mapa general de reportes')
            ->assertSee('2 reportes totales')
            ->assertSee('1 con ubicación')
            ->assertSee('1 sin coordenadas válidas')
            ->assertSee('Centrar en reportes')
            ->assertSee('EA-'.str_pad((string) $located->id, 6, '0', STR_PAD_LEFT))
            ->assertSee('Resuelto')
            ->assertSee('No procedente')
            ->assertSee('data-map-filter-records', false)
            ->assertDontSee('Identidad que no debe salir')
            ->assertDontSee('privado@example.test')
            ->assertDontSee('Título privado no debe salir')
            ->assertDontSee('Otro título privado')
            ->assertDontSee('Reporte eliminado');

        $content = $response->getContent();
        preg_match('/<script type="application\/json" data-map-points>(.*?)<\/script>/s', $content, $pointMatches);
        $points = json_decode($pointMatches[1] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(1, $points, 'Only the report with valid coordinates should become a map marker.');
        $this->assertSame('EA-'.str_pad((string) $located->id, 6, '0', STR_PAD_LEFT), $points[0]['code']);
        $this->assertArrayNotHasKey('title', $points[0]);

        preg_match('/<script type="application\/json" data-map-filter-records>(.*?)<\/script>/s', $content, $recordMatches);
        $filterRecords = json_decode($recordMatches[1] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $filterRecords, 'Every non-deleted report should count in the administrative filters.');
        $this->assertContains(false, array_column($filterRecords, 'hasCoordinates'));
        $this->assertStringContainsString('"latitude":-13.3', $content);
        $this->assertStringNotContainsString('Descripción inventada de prueba.', $content);
    }

    public function test_citizen_can_create_a_report_with_a_private_photo_and_location(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);

        $response = $this->actingAs($citizen)->post(route('reports.store'), [
            'category_id' => $category->id,
            'title' => 'Incidente de prueba ficticio',
            'description' => 'Contenido inventado para prueba automatizada.',
            'location_label' => 'Zona de prueba',
            'latitude' => '-13.30500',
            'longitude' => '-72.11600',
            'photos' => [UploadedFile::fake()->createWithContent(
                'foto.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/X8sAAAAASUVORK5CYII='),
            )],
        ]);

        $report = Report::firstOrFail();
        $response->assertRedirect(route('reports.show', $report));
        $this->assertEquals(-13.305, $report->latitude);
        $this->assertEquals(-72.116, $report->longitude);
        $this->assertDatabaseHas('report_histories', ['report_id' => $report->id, 'status' => 'received']);
        $this->assertCount(1, $report->photos);
        Storage::disk('local')->assertExists($report->photos->first()->path);
        $this->assertStringNotContainsString('foto.png', $report->photos->first()->path);

        $this->actingAs($citizen)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-gallery-open="0"', false)
            ->assertSee(route('reports.photos.show', [$report, $report->photos->first()]), false);
        $this->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Fotografías privadas')
            ->assertSee('data-photo-viewer', false);
    }

    public function test_non_image_upload_is_rejected_by_content_type_validation(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);

        $this->actingAs($citizen)->from(route('reports.create'))->post(route('reports.store'), [
            'category_id' => $category->id,
            'title' => 'Reporte ficticio',
            'description' => 'Contenido inventado de prueba.',
            'location_label' => 'Zona ficticia',
            'photos' => [UploadedFile::fake()->create('no-es-imagen.jpg', 1, 'text/plain')],
        ])->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_report_location_coordinates_must_be_a_valid_pair(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);
        $payload = [
            'category_id' => $category->id,
            'title' => 'Reporte ficticio de ubicación',
            'description' => 'Contenido inventado para prueba.',
            'location_label' => 'Zona ficticia',
        ];

        $this->actingAs($citizen)->from(route('reports.create'))->post(route('reports.store'), [
            ...$payload,
            'latitude' => '10.25',
        ])->assertSessionHasErrors('longitude');

        $this->from(route('reports.create'))->post(route('reports.store'), [
            ...$payload,
            'latitude' => '91',
            'longitude' => '20',
        ])->assertSessionHasErrors('latitude');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_configured_photo_limit_is_enforced_before_report_creation(): void
    {
        config(['reports.max_photos' => 1]);
        $citizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/X8sAAAAASUVORK5CYII=');

        $this->actingAs($citizen)->from(route('reports.create'))->post(route('reports.store'), [
            'category_id' => $category->id,
            'title' => 'Reporte ficticio con demasiadas fotos',
            'description' => 'Contenido inventado de prueba.',
            'location_label' => 'Zona ficticia',
            'photos' => [
                UploadedFile::fake()->createWithContent('uno.png', $png),
                UploadedFile::fake()->createWithContent('dos.png', $png),
            ],
        ])->assertSessionHasErrors('photos');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_citizen_sees_only_own_reports_and_never_exact_coordinates(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $otherCitizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);
        $own = $this->makeReport($citizen, $category, 'Mi reporte ficticio');
        $other = $this->makeReport($otherCitizen, $category, 'Reporte ajeno ficticio');

        $this->actingAs($citizen)->get(route('reports.show', $own))
            ->assertOk()
            ->assertSee('Las coordenadas exactas no se muestran')
            ->assertDontSee('-13.30500');

        $this->get(route('reports.show', $other))->assertNotFound();
    }

    public function test_environmental_staff_can_see_exact_coordinates_only_for_assigned_report(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $otherStaff = User::factory()->create(['role' => 'environmental_staff']);
        $category = Category::create(['name' => 'Demostración']);
        $assigned = $this->makeReport($citizen, $category, 'Asignado ficticio', $staff);
        $unassigned = $this->makeReport($citizen, $category, 'No asignado ficticio', $otherStaff);

        $this->actingAs($staff)->get(route('reports.show', $assigned))
            ->assertOk()
            ->assertSee('-13.30500');

        $this->get(route('reports.show', $unassigned))->assertNotFound();
    }

    public function test_public_list_never_includes_report_text_identity_or_exact_coordinates(): void
    {
        $citizen = User::factory()->create(['name' => 'Nombre Privado Ficticio', 'role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);
        $report = $this->makeReport($citizen, $category, 'Título que no debe publicarse');
        $report->update(['description' => 'Texto privado secreto', 'location_label' => 'Dirección exacta ficticia']);

        $this->get(route('public.reports'))
            ->assertOk()
            ->assertSee('Provincia de Urubamba')
            ->assertDontSee('Nombre Privado Ficticio')
            ->assertDontSee('Título que no debe publicarse')
            ->assertDontSee('Texto privado secreto')
            ->assertDontSee('Dirección exacta ficticia')
            ->assertDontSee('-13.305');
    }

    public function test_photo_endpoint_requires_authorized_report_access(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create(['role' => 'citizen']);
        $stranger = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);
        $report = $this->makeReport($citizen, $category, 'Evidencia ficticia');
        $path = UploadedFile::fake()->createWithContent(
            'foto.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/X8sAAAAASUVORK5CYII='),
        )->store('report-photos', 'local');
        $photo = $report->photos()->create(['path' => $path]);

        $this->actingAs($stranger)->get(route('reports.photos.show', [$report, $photo]))->assertNotFound();
        $this->actingAs($citizen)->get(route('reports.photos.show', [$report, $photo]))->assertOk();
    }

    public function test_private_photo_gallery_supports_multiple_photos_and_assigned_staff_only(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create(['role' => 'citizen']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $otherStaff = User::factory()->create(['role' => 'environmental_staff']);
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['name' => 'Demostración']);
        $report = $this->makeReport($citizen, $category, 'Galería ficticia', $staff);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/X8sAAAAASUVORK5CYII=');

        foreach (['primera.png', 'segunda.png'] as $name) {
            $path = UploadedFile::fake()->createWithContent($name, $png)->store('report-photos', 'local');
            $report->photos()->create(['path' => $path]);
        }

        $photos = $report->photos()->get();
        $this->actingAs($citizen)->get(route('dashboard'))->assertOk()->assertSee('+1')->assertSee('data-gallery-open="1"', false);
        $this->get(route('reports.show', $report))->assertOk()->assertSee('+1');
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('+1');
        $this->get(route('reports.show', $report))->assertOk()->assertSee('+1');
        $this->get(route('reports.photos.show', [$report, $photos[0]]))->assertOk();
        $this->actingAs($staff)->get(route('dashboard'))->assertOk()->assertSee('Galería ficticia')->assertSee('+1');
        $this->get(route('reports.show', $report))->assertOk()->assertSee('data-gallery-open="1"', false);
        $this->get(route('reports.photos.show', [$report, $photos[1]]))->assertOk();
        $this->actingAs($otherStaff)->get(route('reports.show', $report))->assertNotFound();
        $this->get(route('reports.photos.show', [$report, $photos[0]]))->assertNotFound();
    }

    public function test_report_without_photos_shows_neutral_empty_state(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Demostración']);
        $report = $this->makeReport($citizen, $category, 'Sin foto ficticia');

        $this->actingAs($citizen)->get(route('dashboard'))->assertOk()->assertSee('Sin fotografía adjunta');
        $this->get(route('reports.show', $report))->assertOk()->assertSee('Sin fotografía adjunta');
    }

    public function test_citizen_dashboard_uses_only_personal_report_statistics_and_existing_categories(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $otherCitizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Agua de demostración']);
        Category::create(['name' => 'Residuos de demostración']);

        $this->makeReport($citizen, $category, 'Pendiente propio');
        $this->makeReport($citizen, $category, 'En atención propio')->update(['status' => 'in_progress']);
        $this->makeReport($citizen, $category, 'Resuelto propio')->update(['status' => 'resolved']);
        $this->makeReport($citizen, $category, 'Oculto propio')->update(['is_hidden' => true]);
        $this->makeReport($otherCitizen, $category, 'Reporte de otra persona');

        $this->actingAs($citizen)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tu comunidad, un lugar mejor. Cada reporte cuenta.')
            ->assertSee('data-environmental-carousel', false)
            ->assertSee('data-carousel-next', false)
            ->assertSee('Pausar reproducción automática')
            ->assertSee('site-footer', false)
            ->assertSee('Derechos reservados')
            ->assertSee('Provincia de Urubamba, Cusco, Perú')
            ->assertSee('Consejo ambiental')
            ->assertSee('Agua de demostración')
            ->assertSee('Residuos de demostración')
            ->assertSee('Pendiente propio')
            ->assertSee('En atención propio')
            ->assertDontSee('Reporte de otra persona')
            ->assertDontSee('Oculto propio');

        foreach (['bosque.jpg', 'rio-limpio.jpg', 'reciclaje.jpg', 'reforestacion.jpg', 'biodiversidad.jpg'] as $image) {
            $imagePath = public_path('images/environmental-carousel/'.$image);
            $this->assertFileExists($imagePath);
            $this->assertGreaterThan(1000, filesize($imagePath));
            $this->assertNotFalse(getimagesize($imagePath));
            $this->assertStringContainsString(asset('images/environmental-carousel/'.$image), $this->get(route('dashboard'))->getContent());
        }

        $content = $this->get(route('dashboard'))->getContent();
        $this->assertStringContainsString('Reportes realizados', $content);
        $this->assertStringContainsString('Pendientes', $content);
        $this->assertStringContainsString('En atención', $content);
        $this->assertStringContainsString('Resueltos', $content);
        $this->assertMatchesRegularExpression('/Reportes realizados<\/p>.*?<p[^>]*>3<\/p>/s', $content);
    }

    public function test_staff_dashboard_statistics_and_activity_are_scoped_to_assigned_reports(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $otherStaff = User::factory()->create(['role' => 'environmental_staff']);
        $category = Category::create(['name' => 'Demostración']);

        $pending = $this->makeReport($citizen, $category, 'Prioridad asignada', $staff);
        $inProgress = $this->makeReport($citizen, $category, 'En atención asignado', $staff);
        $inProgress->update(['status' => 'in_progress']);
        $resolved = $this->makeReport($citizen, $category, 'Resuelto asignado', $staff);
        $resolved->update(['status' => 'resolved']);
        $notAssigned = $this->makeReport($citizen, $category, 'Reporte de otro trabajador', $otherStaff);

        ActivityLog::create(['user_id' => $staff->id, 'action' => 'report.status_updated', 'subject_type' => 'Report', 'subject_id' => $pending->id, 'details' => ['status' => 'in_progress'], 'created_at' => now()]);
        ActivityLog::create(['user_id' => $staff->id, 'action' => 'report.status_updated', 'subject_type' => 'Report', 'subject_id' => $notAssigned->id, 'details' => ['status' => 'resolved'], 'created_at' => now()->subMinute()]);

        $response = $this->actingAs($staff)->get(route('dashboard'))->assertOk()
            ->assertSee('Tu trabajo contribuye a mantener una comunidad más limpia y saludable.')
            ->assertSee('Prioridad asignada')
            ->assertSee('Actividad reciente')
            ->assertSee('Atención responsable')
            ->assertSee('Reporte EA-'.str_pad((string) $pending->id, 6, '0', STR_PAD_LEFT))
            ->assertDontSee('Reporte de otro trabajador');

        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/Reportes asignados<\/p>.*?<p[^>]*>3<\/p>/s', $content);
        $this->assertMatchesRegularExpression('/Pendientes de atención<\/p>.*?<p[^>]*>1<\/p>/s', $content);
        $this->assertMatchesRegularExpression('/En atención<\/p>.*?<p[^>]*>1<\/p>/s', $content);
        $this->assertMatchesRegularExpression('/Resueltos<\/p>.*?<p[^>]*>1<\/p>/s', $content);
    }

    public function test_empty_citizen_and_staff_dashboards_show_role_appropriate_guidance(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);

        $this->actingAs($citizen)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Todavía no tienes reportes')
            ->assertSee('No hay categorías disponibles por ahora.');

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('No tienes reportes asignados')
            ->assertSee('Aún no hay intervenciones registradas en tus reportes asignados.');
    }

    public function test_only_admin_can_assign_and_only_assigned_staff_can_update_status(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $category = Category::create(['name' => 'Demostración']);
        $report = $this->makeReport($citizen, $category, 'Sin asignar ficticio');

        $this->actingAs($staff)->post(route('reports.assign', $report), ['assigned_to' => $staff->id])->assertForbidden();
        $this->actingAs($admin)->get(route('reports.show', $report))->assertOk()->assertSee('Asignación');
        $this->post(route('reports.assign', $report), ['assigned_to' => $staff->id])->assertRedirect();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'assigned_to' => $staff->id, 'status' => 'assigned']);

        $this->actingAs($staff)->patch(route('reports.status', $report), [
            'status' => 'in_progress', 'note' => 'Actualización ficticia.',
        ])->assertRedirect();
        $this->assertDatabaseHas('report_histories', ['report_id' => $report->id, 'status' => 'in_progress']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'report.assigned', 'subject_id' => $report->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'report.status_updated', 'subject_id' => $report->id]);
    }

    public function test_admin_dashboard_and_user_activity_pages_are_role_protected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->get(route('admin.users'))->assertOk();
        $this->get(route('admin.activity'))->assertOk();
        $this->actingAs($citizen)->get(route('admin.users'))->assertForbidden();
        $this->get(route('admin.activity'))->assertForbidden();
    }

    public function test_only_admin_can_generate_assisted_reset_link_and_audit_excludes_the_secret(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'citizen']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);

        $this->actingAs($target)->post(route('admin.users.password-reset-link', $target))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.users.password-reset-link', $target))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.users'))->assertOk()->assertSee('Restablecer contraseña');
        [$resetUrl, $token, $email] = $this->generateAssistedPasswordResetLink($admin, $target);
        $urlParts = parse_url($resetUrl);
        parse_str($urlParts['fragment'] ?? '', $fragmentData);

        $this->assertSame('/password/reset', $urlParts['path'] ?? null, 'The secret must remain in the fragment rather than an HTTP path or query.');
        $this->assertSame($token, $fragmentData['token'] ?? null);
        $this->assertSame($email, $fragmentData['email'] ?? null);

        $storedToken = DB::table('password_reset_tokens')->where('email', $target->email)->value('token');
        $this->assertNotSame($token, $storedToken, 'Laravel must store only a hash of the reset token.');

        $audit = ActivityLog::query()->where('action', 'user.password_reset_link_created')->latest('id')->firstOrFail();
        $this->assertSame($admin->id, $audit->user_id);
        $this->assertSame($target->id, $audit->subject_id);
        $this->assertSame('User', $audit->subject_type);
        $this->assertSame(['method' => 'assisted', 'expires_in_minutes' => 60], $audit->details);
        $this->assertStringNotContainsString($token, json_encode($audit->details));
        $this->assertStringNotContainsString($resetUrl, json_encode($audit->details));
    }

    public function test_assisted_reset_is_one_time_hashes_password_and_revokes_database_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'citizen']);
        [$resetUrl, $token, $email] = $this->generateAssistedPasswordResetLink($admin, $target);
        $path = parse_url($resetUrl, PHP_URL_PATH);

        DB::table('sessions')->insert([
            'id' => 'active-session-to-revoke',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'automated-test',
            'payload' => 'test-payload',
            'last_activity' => now()->getTimestamp(),
        ]);

        // HTTP GET must not receive the fragment secret; the page script extracts it client-side.
        $this->get($path)->assertOk()->assertSee('data-reset-token', false)->assertSee('window.location.hash', false);

        config(['session.driver' => 'database']);
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $email,
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ])->assertRedirect(route('login'));

        $target->refresh();
        $this->assertTrue(Hash::check('NewSecurePassword123!', $target->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $email]);
        $this->assertDatabaseMissing('sessions', ['id' => 'active-session-to-revoke']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $target->id,
            'action' => 'user.password_reset_completed',
            'subject_type' => 'User',
            'subject_id' => $target->id,
        ]);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $email,
            'password' => 'AnotherSecurePassword123!',
            'password_confirmation' => 'AnotherSecurePassword123!',
        ])->assertStatus(422);
    }

    public function test_assisted_reset_link_expires_using_laravel_broker_configuration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'citizen']);
        [, $token, $email] = $this->generateAssistedPasswordResetLink($admin, $target);

        $this->travel(61)->minutes();
        try {
            $this->post(route('password.update'), [
                'token' => $token,
                'email' => $email,
                'password' => 'NewSecurePassword123!',
                'password_confirmation' => 'NewSecurePassword123!',
            ])->assertStatus(422);
        } finally {
            $this->travelBack();
        }

        $this->assertFalse(Hash::check('NewSecurePassword123!', $target->fresh()->password));
        $this->assertSame(60, config('auth.passwords.users.expire'));
    }

    public function test_configured_mailer_sends_reset_notification_without_logging_link(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.password-reset-link', $target))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('status');

        $emailResetUrl = null;
        Notification::assertSentOnDemand(PasswordResetLinkNotification::class, function ($notification, array $channels, $notifiable) use ($target, &$emailResetUrl): bool {
            if (! in_array('mail', $channels, true) || ($notifiable->routes['mail'] ?? null) !== $target->email) {
                return false;
            }

            $emailResetUrl = $notification->toMail($notifiable)->actionUrl;

            return true;
        });

        $urlParts = parse_url($emailResetUrl);
        parse_str($urlParts['fragment'] ?? '', $fragmentData);
        $this->assertSame('/password/reset', $urlParts['path'] ?? null);
        $this->assertArrayHasKey('token', $fragmentData);
        $this->assertArrayNotHasKey('token', $urlParts['query'] ?? []);

        $audit = ActivityLog::query()->where('action', 'user.password_reset_email_sent')->firstOrFail();
        $this->assertSame($admin->id, $audit->user_id);
        $this->assertSame($target->id, $audit->subject_id);
        $this->assertSame(['method' => 'email', 'expires_in_minutes' => 60], $audit->details);
        $this->assertStringNotContainsString($fragmentData['token'], json_encode($audit->details));
    }

    public function test_citizens_can_soft_delete_only_their_own_unassigned_received_reports(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $other = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Prueba borrado lógico']);
        $own = $this->makeReport($citizen, $category, 'Reporte propio');
        $theirs = $this->makeReport($other, $category, 'Reporte ajeno');
        $assigned = $this->makeReport($citizen, $category, 'Reporte asignado', User::factory()->create(['role' => 'environmental_staff']));

        $this->actingAs($citizen)->delete(route('reports.destroy', $theirs))->assertForbidden();
        $this->delete(route('reports.destroy', $assigned))->assertForbidden();
        $this->delete(route('reports.destroy', $own))->assertRedirect(route('dashboard'));

        $this->assertSoftDeleted('reports', ['id' => $own->id]);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $own->id, 'action' => 'report.citizen_deleted']);
        $this->assertDatabaseHas('reports', ['id' => $theirs->id, 'deleted_at' => null]);
    }

    public function test_citizens_can_request_cancellation_and_admins_can_moderate_and_restore(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'environmental_staff']);
        $category = Category::create(['name' => 'Moderación']);
        $report = $this->makeReport($citizen, $category, 'Reporte de prueba', $staff);

        $this->actingAs($citizen)->post(route('reports.cancellation-request', $report), ['reason' => 'Ya no es necesario'])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $report->id, 'action' => 'report.cancellation_requested']);
        $this->actingAs($staff)->delete(route('reports.destroy', $report))->assertForbidden();

        $this->actingAs($admin)->patch(route('reports.visibility', $report), ['reason' => 'Revisión de contenido'])->assertRedirect();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'is_hidden' => true, 'hidden_by' => $admin->id]);
        $this->delete(route('admin.reports.destroy', $report), ['reason' => 'Duplicado'])->assertRedirect();
        $this->assertSoftDeleted('reports', ['id' => $report->id]);
        $this->get(route('admin.trash'))->assertOk()->assertSee('Duplicado')->assertSee($citizen->name);
        $this->post(route('admin.reports.restore', $report->id))->assertRedirect();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $report->id, 'action' => 'report.admin_deleted']);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $report->id, 'action' => 'report.restored']);
    }

    public function test_report_photos_and_status_history_survive_soft_deletion(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create(['role' => 'citizen']);
        $category = Category::create(['name' => 'Conservación']);
        $report = $this->makeReport($citizen, $category, 'Evidencia preservada');
        $path = UploadedFile::fake()->image('evidencia.jpg')->store('report-photos', 'local');
        $photo = $report->photos()->create(['path' => $path]);
        $history = $report->history()->create(['user_id' => $citizen->id, 'status' => 'received', 'note' => 'Registro inicial', 'created_at' => now()]);

        $this->actingAs($citizen)->delete(route('reports.destroy', $report));
        $this->assertDatabaseHas('report_photos', ['id' => $photo->id, 'report_id' => $report->id]);
        $this->assertDatabaseHas('report_histories', ['id' => $history->id, 'report_id' => $report->id]);
        Storage::disk('local')->assertExists($path);
    }

    private function makeReport(User $citizen, Category $category, string $title, ?User $staff = null): Report
    {
        return Report::create([
            'citizen_id' => $citizen->id,
            'category_id' => $category->id,
            'assigned_to' => $staff?->id,
            'title' => $title,
            'description' => 'Descripción inventada de prueba.',
            'status' => $staff ? 'assigned' : 'received',
            'location_label' => 'Ubicación ficticia de prueba',
            'latitude' => -13.305,
            'longitude' => -72.116,
        ]);
    }

    /** @return array{string, string, string} */
    private function generateAssistedPasswordResetLink(User $admin, User $target): array
    {
        $response = $this->actingAs($admin)
            ->post(route('admin.users.password-reset-link', $target))
            ->assertOk();

        preg_match('/<input[^>]*data-password-reset-link[^>]*value="([^"]*)"/s', $response->getContent(), $matches);
        $resetUrl = html_entity_decode($matches[1] ?? '', ENT_QUOTES | ENT_HTML5);
        $parts = parse_url($resetUrl);
        parse_str($parts['fragment'] ?? '', $fragmentData);

        $this->assertNotSame('', $resetUrl);
        $this->assertIsString($fragmentData['token'] ?? null);
        $this->assertIsString($fragmentData['email'] ?? null);

        return [$resetUrl, $fragmentData['token'], $fragmentData['email']];
    }
}
