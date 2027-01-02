# Knowledge Base - Asisten AI

File ini adalah entry point knowledge base untuk AI Chat Assistant.
Isi file ini dengan informasi dasar yang ingin diketahui asisten AI
tentang bisnis/produk Anda.

Anda bisa memecah topik ke file terpisah dan menautkannya di sini
menggunakan format Markdown link, contoh:

- [Daftar Harga](prices.md)
- [Produk/Unit](units.md)
- [Garansi](warranty.md)
- [FAQ](faq.md)
- [PS Command](ps_command.md)
- [AI Technology Yang Diadapt](ai_tech.md)

Sistem akan otomatis mengikuti link .md di file ini (hingga 4 level
kedalaman) dan menggabungkan semua isinya sebagai konteks untuk AI.

## Contoh Struktur

### Tentang Kami
Tulis deskripsi singkat bisnis/organisasi Anda di sini.

### Produk / Layanan
Jelaskan produk atau layanan utama yang ditawarkan.

### Kontak
Jelaskan cara pelanggan dapat menghubungi Anda (nomor WhatsApp, email, dll).
Nomor WhatsApp utama sebaiknya diatur lewat setting chat_wa_number,
bukan ditulis di sini, supaya konsisten di seluruh sistem.
