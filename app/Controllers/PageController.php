<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;

/**
 * Serves static informational and legal pages.
 */
class PageController extends Controller
{
    /**
     * Show the About page.
     */
    public function about(): void
    {
        $seo = [
            'schema_markup' => '{"@context":"https://schema.org","@type":"AboutPage","name":"OneBuild","url":"https://OneBuild.com","description":"Situs informasi, artikel, dan layanan digital dari OneBuild untuk pembaca di Indonesia.","author":"OneBuild"}',
            '@type' => 'Organization',
            'url' => 'https://OneBuild.com',
            'name' => 'OneBuild',
            'description' => 'Situs informasi, artikel, dan layanan digital dari OneBuild',
            'logo' => 'https://OneBuild.com/assets/img/logo.png'
        ];
        $this->view('pages/about', array_merge([
            'pageTitle' => 'Tentang Kami',
            'metaDescription' => 'Tentang OneBuild.',
        ], $seo));
    }

    /**
     * Show the How It Works page.
     */
    public function howItWorks(): void
    {
$schemaMarkup = '{"@context":"https://schema.org","@type":"HowTo","name":"Cara Kerja OneBuild","description":"Cara menemukan dan memanfaatkan informasi di OneBuild","totalSteps":3,"step":[{"@type":"HowToStep","name":"Telusuri Artikel","text":"Jelajahi daftar artikel yang tersedia di halaman Artikel."},{"@type":"HowToStep","name":"Gunakan Pencarian","text":"Masukkan kata kunci pada kolom pencarian untuk menemukan topik yang Anda butuhkan."},{"@type":"HowToStep","name":"Baca & Manfaatkan","text":"Baca artikel yang relevan dan gunakan informasinya sesuai kebutuhan Anda."}],"@type":"FAQPage","mainEntity":[{"@type":"Question","name":"Apakah OneBuild menjual barang secara langsung?","acceptedAnswer":{"@type":"Answer","text":"Tidak. OneBuild adalah situs informasi dan artikel, bukan toko online."}},{"@type":"Question","name":"Apakah konten OneBuild selalu diperbarui?","acceptedAnswer":{"@type":"Answer","text":"Kami berupaya menjaga konten tetap relevan dan memperbaruinya secara berkala sesuai kebutuhan."}},{"@type":"Question","name":"Bagaimana cara menghubungi OneBuild?","acceptedAnswer":{"@type":"Answer","text":"Silakan kunjungi halaman Hubungi Kami untuk informasi kontak."}}]}';
        $seo = [
            'schema_markup' => $schemaMarkup
        ];
        $this->view('pages/how-it-works', array_merge([
            'pageTitle' => 'Cara Kerja',
            'metaDescription' => 'Cara kerja OneBuild.',
        ], $seo));
    }

    /**
     * Show the Contact page.
     */
    public function contact(): void
    {
        $this->view('pages/contact', [
            'pageTitle' => 'Hubungi Kami',
            'metaDescription' => 'Hubungi OneBuild.',
        ]);
    }

    /**
     * Show the Privacy Policy page.
     */
    public function privacy(): void
    {
        $this->view('pages/privacy', [
            'pageTitle' => 'Kebijakan Privasi',
            'metaDescription' => 'Kebijakan privasi OneBuild.',
        ]);
    }

    /**
     * Show the Terms and Conditions page.
     */
    public function terms(): void
    {
        $this->view('pages/terms', [
            'pageTitle' => 'Syarat & Ketentuan',
            'metaDescription' => 'Syarat dan ketentuan OneBuild.',
        ]);
    }

    /**
     * Show the Affiliate Disclosure page.
     */
    public function disclosure(): void
    {
        $this->view('pages/disclosure', [
            'pageTitle' => 'Pengungkapan Afiliasi',
            'metaDescription' => 'Pengungkapan afiliasi OneBuild.',
        ]);
    }
}