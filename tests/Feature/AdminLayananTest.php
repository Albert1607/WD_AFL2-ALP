<?php

namespace Tests\Feature;

use App\Models\KategoriLayanan;
use App\Models\Layanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminLayananTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_admin_layanan_routes(): void
    {
        $layanan = Layanan::factory()->create();

        $this->get(route('admin.layanan.create'))->assertRedirect(route('login'));
        $this->post(route('admin.layanan.store'), [])->assertRedirect(route('login'));
        $this->get(route('admin.layanan.edit', $layanan))->assertRedirect(route('login'));
        $this->post(route('admin.layanan.update', $layanan), [])->assertRedirect(route('login'));
        $this->delete(route('admin.layanan.destroy', $layanan))->assertRedirect(route('login'));
        $this->assertDatabaseHas('layanan', ['id' => $layanan->id]);
    }

    public function test_non_admin_users_receive_403_for_admin_layanan_routes(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $layanan = Layanan::factory()->create();

        $this->actingAs($user)->get(route('admin.layanan.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.layanan.store'), [])->assertForbidden();
        $this->actingAs($user)->get(route('admin.layanan.edit', $layanan))->assertForbidden();
        $this->actingAs($user)->post(route('admin.layanan.update', $layanan), [])->assertForbidden();
        $this->actingAs($user)->delete(route('admin.layanan.destroy', $layanan))->assertForbidden();
        $this->assertDatabaseHas('layanan', ['id' => $layanan->id]);
    }

    public function test_admin_action_links_are_only_visible_to_admins(): void
    {
        $layanan = Layanan::factory()->create();
        $regularUser = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->admin()->create();

        $this->get(route('layanan.index'))->assertDontSee('Tambah Layanan');
        $this->get(route('layanan.show', $layanan))->assertDontSee('Edit Layanan')->assertDontSee('Hapus Layanan');

        $this->actingAs($regularUser)->get(route('layanan.index'))->assertDontSee('Tambah Layanan');
        $this->actingAs($regularUser)->get(route('layanan.show', $layanan))->assertDontSee('Edit Layanan')->assertDontSee('Hapus Layanan');

        $this->actingAs($admin)->get(route('layanan.index'))->assertSee('Tambah Layanan');
        $this->actingAs($admin)->get(route('layanan.show', $layanan))->assertSee('Edit Layanan')->assertSee('Hapus Layanan');
    }

    public function test_admin_can_view_create_layanan_page(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = KategoriLayanan::factory()->create(['nama_kategori' => 'Perawatan Mesin']);

        $response = $this->actingAs($admin)->get(route('admin.layanan.create'));

        $response->assertOk();
        $response->assertSee('Tambah Layanan Baru');
        $response->assertSee('Perawatan Mesin');
        $response->assertSee('action="'.route('admin.layanan.store').'"', false);
    }

    public function test_admin_can_create_layanan_with_auto_generated_slug_and_image_upload(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $kategori = KategoriLayanan::factory()->create();
        $image = UploadedFile::fake()->image('flushing-ac.jpg', 800, 600);

        $response = $this->actingAs($admin)->post(route('admin.layanan.store'), [
            'kategori_id' => $kategori->id,
            'nama_layanan' => 'Flushing AC Mobil Premium',
            'slug' => '',
            'deskripsi' => 'Pembersihan evaporator, kondensor, dan pengisian freon R134a standar pabrikan.',
            'harga_mulai' => '450000',
            'estimasi_durasi' => '60–90 menit',
            'gambar' => $image,
        ]);

        $created = Layanan::where('slug', 'flushing-ac-mobil-premium')->first();

        $this->assertNotNull($created);
        $response->assertRedirect(route('layanan.show', $created));
        $response->assertSessionHas('success', 'Layanan baru berhasil ditambahkan.');

        $this->assertSame($kategori->id, $created->kategori_id);
        $this->assertSame('Flushing AC Mobil Premium', $created->nama_layanan);
        $this->assertSame('450000.00', $created->harga_mulai);
        $this->assertSame('60–90 menit', $created->estimasi_durasi);
        $this->assertNotNull($created->gambar);
        $this->assertTrue(str_starts_with($created->gambar, 'layanan/'));
        Storage::disk('public')->assertExists($created->gambar);
    }

    public function test_admin_can_create_layanan_with_custom_slug_and_without_image(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = KategoriLayanan::factory()->create();

        $response = $this->actingAs($admin)->post(route('admin.layanan.store'), [
            'kategori_id' => $kategori->id,
            'nama_layanan' => 'Cek Rem Komplit',
            'slug' => 'cek-rem-khusus',
            'deskripsi' => 'Inspeksi kampas rem, minyak rem, kaliper, dan piringan cakram secara menyeluruh.',
            'harga_mulai' => 175000,
            'estimasi_durasi' => '45 menit',
        ]);

        $created = Layanan::where('slug', 'cek-rem-khusus')->first();

        $this->assertNotNull($created);
        $response->assertRedirect(route('layanan.show', $created));
        $this->assertNull($created->gambar);
        $this->assertStringEndsWith('images/layanan/layanan-default.jpg', $created->gambarUrl());
    }

    public function test_admin_can_view_edit_layanan_page(): void
    {
        $admin = User::factory()->admin()->create();
        $layanan = Layanan::factory()->create([
            'nama_layanan' => 'Tune Up Standar',
            'slug' => 'tune-up-standar',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.layanan.edit', $layanan));

        $response->assertOk();
        $response->assertSee('Perbarui Layanan');
        $response->assertSee('Tune Up Standar');
        $response->assertSee('action="'.route('admin.layanan.update', $layanan).'"', false);
    }

    public function test_admin_can_update_layanan_keeping_same_slug_and_replacing_uploaded_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $oldKategori = KategoriLayanan::factory()->create();
        $newKategori = KategoriLayanan::factory()->create();

        $oldPath = UploadedFile::fake()->image('old.jpg')->store('layanan', 'public');
        $layanan = Layanan::factory()->create([
            'kategori_id' => $oldKategori->id,
            'nama_layanan' => 'Layanan Lama',
            'slug' => 'layanan-tetap',
            'deskripsi' => 'Deskripsi lama layanan servis kendaraan yang memadai.',
            'harga_mulai' => 200000,
            'estimasi_durasi' => '45 menit',
            'gambar' => $oldPath,
        ]);

        $newImage = UploadedFile::fake()->image('new.png', 600, 400);

        $response = $this->actingAs($admin)->post(route('admin.layanan.update', $layanan), [
            'kategori_id' => $newKategori->id,
            'nama_layanan' => 'Layanan Baru Diperbarui',
            'slug' => 'layanan-tetap',
            'deskripsi' => 'Deskripsi baru layanan servis kendaraan yang jauh lebih lengkap dan jelas.',
            'harga_mulai' => 325000.50,
            'estimasi_durasi' => '60 menit',
            'gambar' => $newImage,
        ]);

        $layanan->refresh();

        $response->assertRedirect(route('layanan.show', $layanan));
        $response->assertSessionHas('success', 'Layanan berhasil diperbarui.');

        $this->assertSame($newKategori->id, $layanan->kategori_id);
        $this->assertSame('Layanan Baru Diperbarui', $layanan->nama_layanan);
        $this->assertSame('layanan-tetap', $layanan->slug);
        $this->assertSame('325000.50', $layanan->harga_mulai);
        $this->assertSame('60 menit', $layanan->estimasi_durasi);

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($layanan->gambar);
    }

    public function test_admin_can_update_layanan_slug_and_is_redirected_to_new_slug(): void
    {
        $admin = User::factory()->admin()->create();
        $layanan = Layanan::factory()->create([
            'slug' => 'slug-awal',
            'gambar' => 'layanan-ganti-oli.jpg',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.layanan.update', $layanan), [
            'kategori_id' => $layanan->kategori_id,
            'nama_layanan' => 'Nama Baru',
            'slug' => 'slug-baru',
            'deskripsi' => 'Deskripsi diperbarui dengan detail pengerjaan lengkap.',
            'harga_mulai' => 275000,
            'estimasi_durasi' => '90 menit',
        ]);

        $layanan->refresh();

        $this->assertSame('slug-baru', $layanan->slug);
        $this->assertSame('layanan-ganti-oli.jpg', $layanan->gambar);
        $response->assertRedirect(route('layanan.show', 'slug-baru'));
    }

    public function test_store_validates_all_required_fields_on_empty_payload(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->from(route('admin.layanan.create'))
            ->post(route('admin.layanan.store'), []);

        $response->assertRedirect(route('admin.layanan.create'));
        $response->assertSessionHasErrors([
            'kategori_id' => 'Kategori layanan wajib dipilih.',
            'nama_layanan' => 'Nama layanan wajib diisi.',
            'slug' => 'Slug layanan wajib diisi.',
            'deskripsi' => 'Deskripsi layanan wajib diisi.',
            'harga_mulai' => 'Harga mulai wajib diisi.',
            'estimasi_durasi' => 'Estimasi durasi wajib diisi.',
        ]);
    }

    /**
     * @return array<string, array{field: string, value: mixed, expectedMessage: string}>
     */
    public static function invalidLayananFieldProvider(): array
    {
        return [
            'non-existent category' => [
                'field' => 'kategori_id',
                'value' => 999999,
                'expectedMessage' => 'Kategori layanan yang dipilih tidak valid.',
            ],
            'service name too short' => [
                'field' => 'nama_layanan',
                'value' => 'AC',
                'expectedMessage' => 'Nama layanan minimal 3 karakter.',
            ],
            'invalid slug characters' => [
                'field' => 'slug',
                'value' => 'Invalid Slug!!',
                'expectedMessage' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung (-).',
            ],
            'description too short' => [
                'field' => 'deskripsi',
                'value' => 'Pendek',
                'expectedMessage' => 'Deskripsi layanan minimal 10 karakter.',
            ],
            'negative price' => [
                'field' => 'harga_mulai',
                'value' => -5000,
                'expectedMessage' => 'Harga mulai tidak boleh kurang dari 0.',
            ],
            'non-numeric price' => [
                'field' => 'harga_mulai',
                'value' => 'gratis',
                'expectedMessage' => 'Harga mulai harus berupa angka.',
            ],
            'price exceeds decimal column limit' => [
                'field' => 'harga_mulai',
                'value' => 100000000,
                'expectedMessage' => 'Harga mulai maksimal Rp 99.999.999,99.',
            ],
            'duration too short' => [
                'field' => 'estimasi_durasi',
                'value' => '1',
                'expectedMessage' => 'Estimasi durasi minimal 2 karakter.',
            ],
        ];
    }

    #[DataProvider('invalidLayananFieldProvider')]
    public function test_store_rejects_invalid_field_values(string $field, mixed $value, string $expectedMessage): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = KategoriLayanan::factory()->create();

        $payload = [
            'kategori_id' => $kategori->id,
            'nama_layanan' => 'Servis Valid',
            'slug' => 'servis-valid',
            'deskripsi' => 'Deskripsi layanan valid lebih dari sepuluh karakter.',
            'harga_mulai' => 250000,
            'estimasi_durasi' => '60 menit',
        ];
        $payload[$field] = $value;

        $response = $this->actingAs($admin)
            ->from(route('admin.layanan.create'))
            ->post(route('admin.layanan.store'), $payload);

        $response->assertRedirect(route('admin.layanan.create'));
        $response->assertSessionHasErrors([
            $field => $expectedMessage,
        ]);
        $this->assertDatabaseCount('layanan', 0);
    }

    public function test_store_and_update_reject_duplicate_slug(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = KategoriLayanan::factory()->create();
        $existing = Layanan::factory()->create([
            'kategori_id' => $kategori->id,
            'slug' => 'slug-sudah-ada',
        ]);
        $other = Layanan::factory()->create([
            'kategori_id' => $kategori->id,
            'slug' => 'slug-lainnya',
        ]);

        $payload = [
            'kategori_id' => $kategori->id,
            'nama_layanan' => 'Servis Baru',
            'slug' => $existing->slug,
            'deskripsi' => 'Deskripsi layanan valid lebih dari sepuluh karakter.',
            'harga_mulai' => 250000,
            'estimasi_durasi' => '60 menit',
        ];

        $this->actingAs($admin)
            ->post(route('admin.layanan.store'), $payload)
            ->assertSessionHasErrors([
                'slug' => 'Slug layanan sudah digunakan. Gunakan nama atau slug lain.',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.layanan.update', $other), $payload)
            ->assertSessionHasErrors([
                'slug' => 'Slug layanan sudah digunakan. Gunakan nama atau slug lain.',
            ]);
    }

    public function test_store_rejects_invalid_image_file_type_and_oversized_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $kategori = KategoriLayanan::factory()->create();

        $basePayload = [
            'kategori_id' => $kategori->id,
            'nama_layanan' => 'Servis Uji Gambar',
            'slug' => 'servis-uji-gambar',
            'deskripsi' => 'Deskripsi layanan valid lebih dari sepuluh karakter.',
            'harga_mulai' => 250000,
            'estimasi_durasi' => '60 menit',
        ];

        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($admin)
            ->post(route('admin.layanan.store'), [...$basePayload, 'gambar' => $pdfFile])
            ->assertSessionHasErrors(['gambar' => 'File yang diunggah harus berupa gambar.']);

        $oversizedImage = UploadedFile::fake()->image('besar.jpg')->size(3000);
        $this->actingAs($admin)
            ->post(route('admin.layanan.store'), [...$basePayload, 'gambar' => $oversizedImage])
            ->assertSessionHasErrors(['gambar' => 'Ukuran gambar maksimal 2 MB.']);
    }

    public function test_user_provided_layanan_content_is_escaped_in_views(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = KategoriLayanan::factory()->create();

        $this->actingAs($admin)->post(route('admin.layanan.store'), [
            'kategori_id' => $kategori->id,
            'nama_layanan' => 'Servis <script>alert("xss")</script>',
            'slug' => 'servis-xss-check',
            'deskripsi' => 'Deskripsi aman <script>alert("body")</script> untuk pengujian.',
            'harga_mulai' => 150000,
            'estimasi_durasi' => '30 menit',
        ])->assertRedirect();

        $showResponse = $this->get(route('layanan.show', 'servis-xss-check'));
        $showResponse->assertOk();
        $showResponse->assertSee('&lt;script&gt;', false);
        $showResponse->assertDontSee('<script>alert("xss")</script>', false);
        $showResponse->assertDontSee('<script>alert("body")</script>', false);

        $editResponse = $this->actingAs($admin)->get(route('admin.layanan.edit', 'servis-xss-check'));
        $editResponse->assertOk();
        $editResponse->assertDontSee('<script>alert("xss")</script>', false);
        $editResponse->assertDontSee('<script>alert("body")</script>', false);
    }

    public function test_admin_can_delete_layanan_and_its_uploaded_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $uploadedPath = UploadedFile::fake()->image('hapus.jpg')->store('layanan', 'public');
        $layanan = Layanan::factory()->create([
            'nama_layanan' => 'Servis Akan Dihapus',
            'slug' => 'servis-akan-dihapus',
            'gambar' => $uploadedPath,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.layanan.edit', $layanan))
            ->assertOk()
            ->assertSee('action="'.route('admin.layanan.destroy', $layanan).'"', false);

        $response = $this->actingAs($admin)->delete(route('admin.layanan.destroy', $layanan));

        $response->assertRedirect(route('layanan.index'));
        $response->assertSessionHas('success', 'Layanan "Servis Akan Dihapus" berhasil dihapus.');
        $this->assertDatabaseMissing('layanan', ['id' => $layanan->id]);
        Storage::disk('public')->assertMissing($uploadedPath);
    }

    public function test_admin_can_delete_layanan_with_static_seeded_image(): void
    {
        $admin = User::factory()->admin()->create();
        $layanan = Layanan::factory()->create([
            'nama_layanan' => 'Servis Seeded',
            'gambar' => 'layanan-ganti-oli.jpg',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.layanan.destroy', $layanan));

        $response->assertRedirect(route('layanan.index'));
        $this->assertDatabaseMissing('layanan', ['id' => $layanan->id]);
    }

    public function test_deleting_nonexistent_layanan_returns_404(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete('/admin/layanan/tidak-ada')
            ->assertNotFound();
    }
}
