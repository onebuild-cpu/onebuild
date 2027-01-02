import os
import threading
import tkinter as tk
from tkinter import filedialog, messagebox
import fitz  # PyMuPDF


class PDFImageExtractorApp:
    def __init__(self, root):
        self.root = root
        self.root.title("PDF Image Extractor (PNG)")
        self.root.geometry("460x220")
        self.root.resizable(False, False)

        # Label Instruksi
        self.label_info = tk.Label(
            root,
            text="Pilih file PDF untuk mengekstrak semua gambar ke format PNG.\n"
                 "Hasil disimpan di folder yang sama dengan nama PDF.",
            font=("Arial", 10),
            pady=15
        )
        self.label_info.pack()

        # Tombol Pilih File PDF & Ekstrak
        self.btn_select = tk.Button(
            root,
            text="Pilih File PDF & Ekstrak",
            font=("Arial", 10, "bold"),
            bg="#0078D7",
            fg="white",
            padx=20,
            pady=10,
            command=self.start_extraction_thread
        )
        self.btn_select.pack(pady=5)

        # Label Status
        self.label_status = tk.Label(
            root,
            text="Status: Menunggu file...",
            font=("Arial", 9),
            fg="#555555",
            pady=15
        )
        self.label_status.pack()

    def start_extraction_thread(self):
        pdf_path = filedialog.askopenfilename(
            title="Pilih File PDF",
            filetypes=[("PDF Files", "*.pdf")]
        )
        if not pdf_path:
            return

        # Nonaktifkan tombol sementara proses berjalan
        self.btn_select.config(state=tk.DISABLED)
        self.label_status.config(text="Status: Memproses PDF...", fg="#0078D7")

        # Jalankan di thread terpisah agar GUI tidak freeze
        threading.Thread(target=self.extract_images, args=(pdf_path,), daemon=True).start()

    def extract_images(self, pdf_path):
        try:
            doc = fitz.open(pdf_path)
            pdf_dir = os.path.dirname(pdf_path)
            pdf_base_name = os.path.splitext(os.path.basename(pdf_path))[0]

            # Buat folder output sesuai nama PDF agar rapi
            output_dir = os.path.join(pdf_dir, f"{pdf_base_name}_images")
            os.makedirs(output_dir, exist_ok=True)

            seen_xrefs = set()  # Mencegah gambar duplikat yang dipakai berulang di PDF
            image_count = 0

            for page_index in range(len(doc)):
                page = doc[page_index]
                image_list = page.get_images(full=True)

                for img in image_list:
                    xref = img[0]
                    smask = img[1]  # Referensi alpha mask / transparansi (jika ada)

                    # Skip jika gambar dengan xref sama sudah diekstrak
                    if xref in seen_xrefs:
                        continue
                    seen_xrefs.add(xref)

                    image_count += 1
                    pix = fitz.Pixmap(doc, xref)

                    # Jika gambar memiliki transparansi (smask > 0), gabungkan alpha mask-nya
                    if smask > 0:
                        pix_mask = fitz.Pixmap(doc, smask)
                        if pix.alpha == 0:
                            pix = fitz.Pixmap(pix, pix_mask)
                        pix_mask = None

                    # Konversi ke RGB/RGBA jika colorspace berupa CMYK atau selain RGB/Gray
                    if pix.colorspace and pix.colorspace.n > 3:
                        pix = fitz.Pixmap(fitz.csRGB, pix)

                    # Format nama: namapdf-001.png, namapdf-002.png, dst.
                    output_filename = f"{pdf_base_name}-{image_count:03d}.png"
                    output_path = os.path.join(output_dir, output_filename)

                    pix.save(output_path)
                    pix = None  # Bebaskan memori

            doc.close()

            self.root.after(0, self.on_success, image_count, output_dir)

        except Exception as e:
            self.root.after(0, self.on_error, str(e))

    def on_success(self, count, output_dir):
        self.btn_select.config(state=tk.NORMAL)
        if count > 0:
            self.label_status.config(
                text=f"Selesai! {count} gambar disimpan di folder:\n{os.path.basename(output_dir)}",
                fg="green"
            )
            messagebox.showinfo(
                "Berhasil",
                f"Berhasil mengekstrak {count} gambar ke:\n{output_dir}"
            )
        else:
            self.label_status.config(text="Selesai: Tidak ada gambar ditemukan.", fg="#D97706")
            messagebox.showwarning("Info", "Tidak ada gambar yang ditemukan di dalam file PDF ini.")

    def on_error(self, error_msg):
        self.btn_select.config(state=tk.NORMAL)
        self.label_status.config(text="Status: Terjadi kesalahan.", fg="red")
        messagebox.showerror("Error", f"Gagal memproses PDF:\n{error_msg}")


if __name__ == "__main__":
    root = tk.Tk()
    app = PDFImageExtractorApp(root)
    root.mainloop()