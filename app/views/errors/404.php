<?php $ke = user() ? home_for(user()) : '/'; ?>
<?php partial('kosong', ['nada' => 'merah', 'ikon' => 'search', 'judul' => 'Halaman tidak ditemukan', 'teks' => 'Alamat yang kamu buka tidak ada atau sudah dipindahkan. Periksa lagi tautannya, ya.', 'aksi' => '<a href="' . e($ke) . '" class="btn">Kembali ke beranda</a><button type="button" class="btn abu" data-kembali-js>Halaman sebelumnya</button>']); ?>
<p class="muted" style="text-align: center; font-size: 11px; padding: 16px">Kode 404</p>
