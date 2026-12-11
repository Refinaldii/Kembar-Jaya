<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@kembarjaya.com'],
            [
                'name' => 'Administrator',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'pelanggan@kembarjaya.com'],
            [
                'name' => 'Budi Petani',
                'password' => bcrypt('password'),
                'role' => 'user',
            ]
        );

        $categories = [
            [
                'name' => 'Tanaman Hias',
                'slug' => 'tanaman-hias',
                'description' => 'Koleksi tanaman hias indoor dan outdoor berkualitas unggul.',
            ],
            [
                'name' => 'Pupuk Organik',
                'slug' => 'pupuk-organik',
                'description' => 'Nutrisi alami ramah lingkungan untuk kesuburan tanah dan tanaman.',
            ],
            [
                'name' => 'Bibit Sayuran',
                'slug' => 'bibit-sayuran',
                'description' => 'Benih dan bibit sayuran pilihan dengan daya tumbuh tinggi.',
            ],
            [
                'name' => 'Media Tanam',
                'slug' => 'media-tanam',
                'description' => 'Media tanam siap pakai yang gembur, poros, dan kaya unsur hara.',
            ],
        ];

        $categoryModels = [];
        foreach ($categories as $cat) {
            $categoryModels[$cat['slug']] = Category::firstOrCreate(
                ['slug' => $cat['slug']],
                $cat
            );
        }

        $products = [
            [
                'category_id' => $categoryModels['tanaman-hias']->id,
                'name' => 'Monstera Deliciosa',
                'description' => "Tanaman hias indoor populer dengan daun berlubang alami yang estetik.\n\nSpesifikasi:\n- Tinggi tanaman: 35-45 cm\n- Diameter pot: 18 cm\n- Perawatan: Cahaya tidak langsung, siram 2x seminggu.",
                'price' => 85000,
                'stock' => 18,
                'image' => null,
            ],
            [
                'category_id' => $categoryModels['tanaman-hias']->id,
                'name' => 'Aglaonema Silver Queen',
                'description' => "Tanaman hias daun corak perak hijau yang tahan di dalam ruangan dan mudah dirawat pemula.",
                'price' => 75000,
                'stock' => 14,
                'image' => null,
            ],
            [
                'category_id' => $categoryModels['tanaman-hias']->id,
                'name' => 'Lidah Mertua (Sansevieria)',
                'description' => "Tanaman penyaring udara alami yang sangat tangguh, cocok untuk ruang tamu maupun meja kerja.",
                'price' => 40000,
                'stock' => 25,
                'image' => null,
            ],
            [
                'category_id' => $categoryModels['pupuk-organik']->id,
                'name' => 'Pupuk Organik Cair 500ml',
                'description' => "Pupuk organik cair hasil fermentasi alami untuk merangsang pertumbuhan daun, akar, dan buah tanpa residu kimia.",
                'price' => 45000,
                'stock' => 40,
                'image' => null,
            ],
            [
                'category_id' => $categoryModels['pupuk-organik']->id,
                'name' => 'Kompos Bokashi Matang 5kg',
                'description' => "Pupuk kompos bokashi fermentasi EM4 siap pakai, memperbaiki struktur tanah dan meningkatkan mikroba baik.",
                'price' => 30000,
                'stock' => 32,
                'image' => null,
            ],
            [
                'category_id' => $categoryModels['bibit-sayuran']->id,
                'name' => 'Paket Bibit Sayuran 6 Jenis',
                'description' => "Paket lengkap benih unggulan: Bayam, Kangkung, Pakcoy, Tomat Cherry, Cabai Rawit, dan Selada. Cocok untuk kebun rumahan.",
                'price' => 60000,
                'stock' => 22,
                'image' => null,
            ],
            [
                'category_id' => $categoryModels['bibit-sayuran']->id,
                'name' => 'Bibit Tomat Cherry Unggul',
                'description' => "Bibit tomat cherry produktif dengan rasa manis segar, cocok ditanam di polybag maupun pot balkon.",
                'price' => 25000,
                'stock' => 30,
                'image' => null,
            ],
            [
                'category_id' => $categoryModels['media-tanam']->id,
                'name' => 'Media Tanam Premium Cocopeat 5kg',
                'description' => "Campuran cocopeat steril, sekam bakar, dan kompos organik dengan aerasi optimal untuk akar tanaman.",
                'price' => 35000,
                'stock' => 50,
                'image' => null,
            ],
        ];

        foreach ($products as $prod) {
            Product::firstOrCreate(
                ['name' => $prod['name']],
                $prod
            );
        }

        $articles = [
            [
                'title' => 'Panduan Lengkap Berkebun di Lahan Sempit untuk Pemula',
                'slug' => 'panduan-lengkap-berkebun-di-lahan-sempit',
                'category' => 'Tips Dasar',
                'excerpt' => 'Pelajari cara memulai kebun sayur produktif di teras atau balkon rumah meski dengan lahan terbatas.',
                'content' => "Berkebun di lahan sempit bukan lagi halangan untuk memiliki kebun produktif. Dengan perencanaan yang tepat, Anda bisa menghasilkan sayuran segar sendiri di rumah meski hanya memiliki balkon atau teras kecil.\n\n1. Pilih Tanaman yang Tepat\nUntuk lahan sempit, pilihlah tanaman yang tidak memerlukan ruang luas seperti bayam, kangkung, seledri, tomat cherry, dan cabai. Tanaman ini tumbuh baik dalam pot atau polybag dan bisa dipanen dalam waktu relatif singkat.\n\n2. Persiapkan Media Tanam yang Poros\nGunakan campuran tanah subur, kompos matang, dan cocopeat/sekam bakar dengan perbandingan 2:1:1. Media tanam yang gembur dan kaya nutrisi akan mendukung pertumbuhan akar yang optimal.\n\n3. Atur Penyiraman dan Pencahayaan\nPastikan tanaman mendapatkan sinar matahari minimal 4-6 jam sehari. Siram secara teratur pada pagi atau sore hari, dan pastikan pot memiliki lubang drainase agar akar tidak membusuk.",
                'author_id' => $admin->id,
                'is_published' => true,
            ],
            [
                'title' => 'Cara Menanam dan Merawat Monstera agar Daunnya Sehat Berlubang',
                'slug' => 'cara-menanam-monstera-agar-daunnya-sehat',
                'category' => 'Perawatan',
                'excerpt' => 'Tips lengkap memilih media tanam, pencahayaan, dan jadwal penyiraman untuk Monstera Deliciosa.',
                'content' => "Monstera Deliciosa adalah salah satu tanaman hias indoor favorit karena bentuk daunnya yang unik dan artistik.\n\n1. Pencahayaan Tidak Langsung\nTempatkan Monstera di area dengan cahaya terang tidak langsung. Paparan sinar matahari langsung di siang hari dapat membuat tepi daun terbakar.\n\n2. Media Tanam Berongga\nMonstera menyukai media tanam yang cepat mengalirkan air. Campurkan sekam bakar, cocopeat, perlite, dan sedikit kompos.\n\n3. Penyiraman dan Pembersihan Daun\nSiram hanya ketika 2-3 cm bagian atas media terasa kering. Lap permukaan daun secara berkala dengan kain lembab agar debu tidak menghambat fotosintesis.",
                'author_id' => $admin->id,
                'is_published' => true,
            ],
            [
                'title' => 'Mengenal Manfaat Pupuk Organik Cair vs Kompos Padat',
                'slug' => 'mengenal-manfaat-pupuk-organik-cair-vs-kompos',
                'category' => 'Penggunaan Pupuk',
                'excerpt' => 'Pahami perbedaan fungsi pupuk organik cair dan kompos padat serta waktu aplikasi terbaiknya.',
                'content' => "Memilih jenis pupuk organik yang tepat membantu tanaman tumbuh maksimal sekaligus menjaga kesehatan tanah jangka panjang.\n\n1. Kompos Padat / Bokashi\nBerfungsi sebagai pembenah struktur tanah dan sumber nutrisi pelepasan lambat (slow release). Ideal dicampurkan saat persiapan media tanam.\n\n2. Pupuk Organik Cair (POC)\nLebih cepat diserap oleh akar maupun daun karena unsur haranya sudah terlarut. Cocok diberikan setiap 7-10 hari sekali pada fase pertumbuhan vegetatif dan pembuahan.\n\nKombinasi keduanya memberikan hasil panen yang lebih sehat dan melimpah.",
                'author_id' => $admin->id,
                'is_published' => true,
            ],
            [
                'title' => 'Cara Menanam Tomat Cherry di Pot agar Berbuah Lebat',
                'slug' => 'cara-menanam-tomat-cherry-di-pot',
                'category' => 'Budidaya Tanaman',
                'excerpt' => 'Langkah praktis menyemai, memindahkan bibit, memasang ajir, dan memupuk tomat cherry di rumah.',
                'content' => "Tomat cherry sangat cocok dibudidayakan di pot berdiameter 25-30 cm di halaman rumah.\n\n1. Penyemaian Benih\nSemai benih di tray semai menggunakan cocopeat lembab selama 10-14 hari hingga muncul 4 daun sejati.\n\n2. Pindah Tanam dan Pasang Ajir\nPindahkan bibit ke pot permanen dan pasang ajir bambu sejak awal agar batang tidak patah saat berbuah.\n\n3. Pemangkasan Tunas Air\nBuang tunas air yang tumbuh di ketiak daun agar nutrisi fokus pada pembentukan bunga dan buah.",
                'author_id' => $admin->id,
                'is_published' => true,
            ],
            [
                'title' => 'Mengatasi Hama Tanaman Secara Alami dengan Pestisida Nabati',
                'slug' => 'mengatasi-hama-tanaman-dengan-pestisida-nabati',
                'category' => 'Perawatan',
                'excerpt' => 'Solusi aman bebas bahan kimia keras untuk mengusir kutu daun, ulat, dan tungau di kebun rumah.',
                'content' => "Serangan kutu daun dan ulat sering menjadi kendala saat berkebun di rumah. Anda bisa membuat pestisida nabati sederhana yang aman bagi keluarga.\n\n1. Campuran Bawang Putih dan Sabun Cuci Piring Alami\nHaluskan 5 siung bawang putih, rendam dalam 1 liter air semalaman, saring, lalu tambahkan 2 tetes sabun cair lembut sebagai perekat.\n\n2. Waktu Penyemprotan\nSemprotkan pada bagian bawah daun di sore hari agar tidak menyebabkan daun terbakar sinar matahari.",
                'author_id' => $admin->id,
                'is_published' => true,
            ],
        ];

        foreach ($articles as $art) {
            Article::firstOrCreate(
                ['slug' => $art['slug']],
                $art
            );
        }
    }
}
