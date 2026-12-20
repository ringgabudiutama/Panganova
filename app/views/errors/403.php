<?php $u = user(); ?>
<?php partial('kosong', ['nada' => 'merah', 'ikon' => 'lock', 'judul' => 'Kamu tidak punya akses ke halaman ini', 'teks' => $u ? 'Halaman ini khusus untuk ' . ($u['role'] === 'mitra' ? 'pembeli' : 'mitra toko') . '. Masuk dengan akun yang sesuai kalau ingin membukanya.' : 'Masuk dulu untuk membuka halaman ini.',
  'aksi' => $u ? '<a href="' . e(home_for($u)) . '" class="btn">Kembali ke beranda</a><form method="post" action="/keluar" style="display:flex">' . csrf_field() . '<button class="btn abu">Masuk dengan akun lain</button></form>' : '<a href="/masuk" class="btn">Masuk</a>']); ?>
<p class="muted" style="text-align: center; font-size: 11px; padding: 16px">Kode 403</p>
