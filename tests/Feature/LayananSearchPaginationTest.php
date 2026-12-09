<?php

namespace Tests\Feature;

use App\Models\KategoriLayanan;
use App\Models\Layanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class LayananSearchPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_layanan_index_paginates_five_services_per_page(): void
    {
        $kategori = KategoriLayanan::factory()->create();

        for ($i = 1; $i <= 7; $i++) {
            Layanan::factory()->create([
                'kategori_id' => $kategori->id,
                'nama_layanan' => "Layanan Servis {$i}",
                'slug' => "layanan-servis-{$i}",
            ]);
        }

        $pageOne = $this->get(route('layanan.index'));

        $pageOne->assertOk();
        $pageOne->assertViewHas('layanan', function (LengthAwarePaginator $paginator): bool {
            return $paginator->perPage() === 5
                && $paginator->count() === 5
                && $paginator->total() === 7;
        });
        $pageOne->assertSee('Layanan Servis 1');
        $pageOne->assertSee('Layanan Servis 5');
        $pageOne->assertDontSee('Layanan Servis 6');
        $pageOne->assertSee('page=2');

        $pageTwo = $this->get(route('layanan.index', ['page' => 2]));

        $pageTwo->assertOk();
        $pageTwo->assertViewHas('layanan', function (LengthAwarePaginator $paginator): bool {
            return $paginator->count() === 2
                && $paginator->currentPage() === 2;
        });
        $pageTwo->assertSee('Layanan Servis 6');
        $pageTwo->assertSee('Layanan Servis 7');
        $pageTwo->assertDontSee('Layanan Servis 1');
    }

    public function test_layanan_index_searches_by_name_description_and_category_case_insensitively(): void
    {
        $kategoriAki = KategoriLayanan::factory()->create([
            'nama_kategori' => 'Kelistrikan & Aki',
            'slug' => 'kelistrikan-aki',
        ]);
        $kategoriMesin = KategoriLayanan::factory()->create([
            'nama_kategori' => 'Mesin & Injeksi',
            'slug' => 'mesin-injeksi',
        ]);

        Layanan::factory()->create([
            'kategori_id' => $kategoriMesin->id,
            'nama_layanan' => 'Ganti Oli Mesin',
            'slug' => 'ganti-oli-mesin',
            'deskripsi' => 'Penggantian pelumas standar pabrikan.',
        ]);
        Layanan::factory()->create([
            'kategori_id' => $kategoriMesin->id,
            'nama_layanan' => 'Tune Up Standar',
            'slug' => 'tune-up-standar',
            'deskripsi' => 'Pembersihan ruang bakar dengan scanner OBD-II.',
        ]);
        Layanan::factory()->create([
            'kategori_id' => $kategoriAki->id,
            'nama_layanan' => 'Cek Alternator',
            'slug' => 'cek-alternator',
            'deskripsi' => 'Pengecekan arus pengisian kendaraan.',
        ]);

        $byName = $this->get(route('layanan.index', ['search' => 'oli']));

        $byName->assertOk();
        $byName->assertSee('Ganti Oli Mesin');
        $byName->assertDontSee('Tune Up Standar');
        $byName->assertDontSee('Cek Alternator');

        $byDescription = $this->get(route('layanan.index', ['search' => 'obd-ii']));

        $byDescription->assertOk();
        $byDescription->assertSee('Tune Up Standar');
        $byDescription->assertDontSee('Ganti Oli Mesin');
        $byDescription->assertDontSee('Cek Alternator');

        $byCategory = $this->get(route('layanan.index', ['search' => 'kelistrikan']));

        $byCategory->assertOk();
        $byCategory->assertSee('Cek Alternator');
        $byCategory->assertDontSee('Ganti Oli Mesin');
        $byCategory->assertDontSee('Tune Up Standar');
    }

    public function test_layanan_index_combines_search_and_category_filter_without_leaking_other_categories(): void
    {
        $kategoriRem = KategoriLayanan::factory()->create([
            'nama_kategori' => 'Kaki-kaki & Rem',
            'slug' => 'kaki-kaki-rem',
        ]);
        $kategoriRutin = KategoriLayanan::factory()->create([
            'nama_kategori' => 'Perawatan Rutin',
            'slug' => 'perawatan-rutin',
        ]);

        Layanan::factory()->create([
            'kategori_id' => $kategoriRem->id,
            'nama_layanan' => 'Ganti Kampas Rem',
            'slug' => 'ganti-kampas-rem',
            'deskripsi' => 'Penggantian kampas rem depan dan belakang.',
        ]);
        Layanan::factory()->create([
            'kategori_id' => $kategoriRutin->id,
            'nama_layanan' => 'Servis Rutin Rem & Oli',
            'slug' => 'servis-rutin-rem-oli',
            'deskripsi' => 'Pengecekan rem dan penggantian oli berkala.',
        ]);

        $response = $this->get(route('layanan.index', [
            'kategori' => 'kaki-kaki-rem',
            'search' => 'Rem',
        ]));

        $response->assertOk();
        $response->assertSee('Ganti Kampas Rem');
        $response->assertDontSee('Servis Rutin Rem &amp; Oli', false);
        $response->assertDontSee('Servis Rutin Rem & Oli');
    }

    public function test_layanan_index_paginates_search_results_by_five_and_preserves_query_string(): void
    {
        $kategori = KategoriLayanan::factory()->create([
            'slug' => 'mesin-injeksi',
        ]);

        for ($i = 1; $i <= 6; $i++) {
            Layanan::factory()->create([
                'kategori_id' => $kategori->id,
                'nama_layanan' => "Servis Transmisi {$i}",
                'slug' => "servis-transmisi-{$i}",
            ]);
        }

        Layanan::factory()->create([
            'kategori_id' => $kategori->id,
            'nama_layanan' => 'Spooring Roda',
            'slug' => 'spooring-roda',
            'deskripsi' => 'Penyetelan sudut roda kendaraan.',
        ]);

        $pageOne = $this->get(route('layanan.index', [
            'kategori' => 'mesin-injeksi',
            'search' => 'Transmisi',
        ]));

        $pageOne->assertOk();
        $pageOne->assertViewHas('layanan', function (LengthAwarePaginator $paginator): bool {
            return $paginator->count() === 5
                && $paginator->total() === 6
                && str_contains((string) $paginator->nextPageUrl(), 'search=Transmisi')
                && str_contains((string) $paginator->nextPageUrl(), 'kategori=mesin-injeksi');
        });
        $pageOne->assertSee('Servis Transmisi 1');
        $pageOne->assertSee('Servis Transmisi 5');
        $pageOne->assertDontSee('Servis Transmisi 6');
        $pageOne->assertDontSee('Spooring Roda');

        $pageTwo = $this->get(route('layanan.index', [
            'kategori' => 'mesin-injeksi',
            'search' => 'Transmisi',
            'page' => 2,
        ]));

        $pageTwo->assertOk();
        $pageTwo->assertSee('Servis Transmisi 6');
        $pageTwo->assertDontSee('Servis Transmisi 1');
        $pageTwo->assertSee('value="Transmisi"', false);
    }

    public function test_layanan_index_shows_empty_state_when_search_has_no_matches(): void
    {
        Layanan::factory()->create([
            'nama_layanan' => 'Ganti Oli Mesin',
            'slug' => 'ganti-oli-mesin',
        ]);

        $response = $this->get(route('layanan.index', ['search' => 'tidak-ditemukan-xyz']));

        $response->assertOk();
        $response->assertSee('Tidak ada layanan yang cocok dengan');
        $response->assertSee('tidak-ditemukan-xyz');
        $response->assertSee('Tampilkan semua layanan');
    }

    public function test_layanan_index_escapes_search_query_and_handles_array_query_safely(): void
    {
        Layanan::factory()->create();

        $xssResponse = $this->get(route('layanan.index', [
            'search' => '<script>alert("xss")</script>',
        ]));

        $xssResponse->assertOk();
        $xssResponse->assertSee('&lt;script&gt;', false);
        $xssResponse->assertDontSee('<script>alert("xss")</script>', false);

        $arrayQueryResponse = $this->get('/layanan?search[]=invalid&kategori[]=invalid');

        $arrayQueryResponse->assertOk();
    }
}
