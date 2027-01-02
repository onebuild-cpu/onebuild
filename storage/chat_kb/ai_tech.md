## Teknologi AI Chat (RAG)

Fitur AI Chat di OneBuild menggunakan konsep **RAG (Retrieval-Augmented Generation)** versi ringan berbasis file Markdown (tanpa vector database eksternal seperti Pinecone atau Chroma).

Cara kerjanya terdiri dari 3 tahap:
1. **Retrieval (Pengambilan Data):** Saat pengunjung mengirim pertanyaan, sistem membaca file `index.md` di folder `storage/chat_kb/` beserta seluruh file `.md` lain yang ditautkan di dalamnya secara rekursif (hingga 4 level kedalaman).
2. **Augmentation (Penggabungan Konteks):** Isi dokumen yang relevan digabungkan bersama riwayat percakapan (dari tabel `chat_sessions` dan `chat_messages`) serta pertanyaan pengunjung sebagai konteks tambahan.
3. **Generation (Pembuatan Jawaban):** Konteks tersebut dikirim ke model AI melalui API untuk menghasilkan jawaban yang akurat dan sesuai dengan data bisnis.

Keunggulan pendekatan ini: ultra-ringan, zero-dependency (pure PHP & MySQL), mudah dikelola langsung lewat file Markdown di dashboard, dan tetap hemat token (bisa dilengkapi hook opsional `kb_loader.php` untuk filter berbasis kata kunci).