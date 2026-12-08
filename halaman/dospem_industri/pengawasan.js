
document.addEventListener("DOMContentLoaded", function () {

    const modal = document.getElementById("supervisionModal");
    const historyModal = document.getElementById("historyModal");

    const mahasiswaData = {
        "2307411021": {
            nama: "Nadia Prameswari",
            divisi: "Pengembangan Produk",
            nim: "2307411021",
            periode: "Minggu ke-4 · 2–6 Nov 2026",
            kegiatan: "Mengembangkan fitur aplikasi dan melakukan pengujian antarmuka.",
            masalah: "Beberapa bagian fitur masih memerlukan penyesuaian.",
            kehadiran: "96%"
        },

        "2307411034": {
            nama: "Rizky Ramadhan",
            divisi: "Infrastruktur TI",
            nim: "2307411034",
            periode: "Minggu ke-4 · 2–6 Nov 2026",
            kegiatan: "Melakukan konfigurasi jaringan dan dokumentasi infrastruktur.",
            masalah: "Seluruh pekerjaan utama telah diselesaikan.",
            kehadiran: "96%"
        },

        "2307411008": {
            nama: "Alya Putri",
            divisi: "Desain Produk",
            nim: "2307411008",
            periode: "Minggu ke-4 · 2–6 Nov 2026",
            kegiatan: "Menyelesaikan desain antarmuka dan dokumentasi produk.",
            masalah: "Tidak ditemukan kendala berarti selama pengawasan.",
            kehadiran: "100%"
        },

        "2307411015": {
            nama: "Dimas Saputra",
            divisi: "Pengembangan Produk",
            nim: "2307411015",
            periode: "Minggu ke-4 · 2–6 Nov 2026",
            kegiatan: "Menyusun kebutuhan dan dokumentasi API pengembangan aplikasi.",
            masalah: "Akses basis data uji belum tersedia. Diperlukan koordinasi dengan tim infrastruktur TI.",
            kehadiran: "80%"
        },

        "2307411042": {
            nama: "Salsabila Zahra",
            divisi: "Penjaminan Mutu",
            nim: "2307411042",
            periode: "Minggu ke-4 · 2–6 Nov 2026",
            kegiatan: "Melakukan pengujian sistem dan menyusun laporan hasil pengujian.",
            masalah: "Pekerjaan berjalan sesuai jadwal dan tidak terdapat kendala utama.",
            kehadiran: "97%"
        },

        "2307411019": {
            nama: "Fajar Maulana",
            divisi: "Analitik Data",
            nim: "2307411019",
            periode: "Minggu ke-4 · 2–6 Nov 2026",
            kegiatan: "Mengolah data dan membuat dokumentasi hasil analisis.",
            masalah: "Beberapa data masih menunggu proses validasi.",
            kehadiran: "94%"
        }
    };


    // BUKA MODAL DETAIL
    function bukaDetail(nim) {

        const data = mahasiswaData[nim];

        if (!data) return;

        document.getElementById("detailStudentName").textContent =
            data.nama;

        document.getElementById("detailDivision").textContent =
            data.divisi + " · Pengawasan langsung";

        document.getElementById("detailPeriod").textContent =
            data.periode;

        document.getElementById("detailActivity").textContent =
            data.kegiatan;

        document.getElementById("detailProblemTitle").textContent =
            data.masalah;

        document.getElementById("detailProblem").textContent =
            "Catatan pengawasan berdasarkan kondisi mahasiswa selama kegiatan PKL berlangsung. Tindak lanjut dapat disesuaikan oleh pembimbing.";

        document.getElementById("detailAttendance").textContent =
            data.kehadiran;

        document.getElementById("detailNim").textContent =
            "Catatan tinjauan · " + data.nim;

        document.getElementById("followupNim").value = nim;

        // Reset form ketika memilih mahasiswa lain
        document.getElementById("followupForm").reset();
        document.getElementById("followupNim").value = nim;

        document.getElementById("followupStatus").value =
            "Dalam penanganan";

        modal.classList.add("show");
        document.body.style.overflow = "hidden";
    }


    // TOMBOL DETAIL
    document.querySelectorAll(".detail-button").forEach(button => {

        button.addEventListener("click", function () {
            bukaDetail(this.dataset.nim);
        });

    });


    // TUTUP MODAL
    function tutupModal() {
        modal.classList.remove("show");
        document.body.style.overflow = "";
    }

    document.querySelector(".close-modal")
        .addEventListener("click", tutupModal);

    document.querySelector(".close-text")
        .addEventListener("click", tutupModal);

    document.getElementById("modalBackdrop")
        .addEventListener("click", tutupModal);


    // FILTER PENCARIAN
    const search = document.getElementById("searchMonitoring");
    const division = document.getElementById("filterDivision");
    const condition = document.getElementById("filterCondition");

    const rows = document.querySelectorAll("#monitoringRows tr");

    function filterTable() {

        const keyword = search.value.toLowerCase();

        rows.forEach(row => {

            const nama = row.dataset.name;
            const nim = row.dataset.nim;
            const divisi = row.dataset.division;
            const kondisi = row.dataset.condition;

            const cocokKeyword =
                nama.includes(keyword) || nim.includes(keyword);

            const cocokDivisi =
                !division.value || divisi === division.value;

            const cocokKondisi =
                !condition.value || kondisi === condition.value;

            row.style.display =
                cocokKeyword && cocokDivisi && cocokKondisi
                    ? ""
                    : "none";

        });
    }

    search.addEventListener("input", filterTable);
    division.addEventListener("change", filterTable);
    condition.addEventListener("change", filterTable);


    // SIMPAN TINDAK LANJUT (DEMO)
    document.getElementById("followupForm")
        .addEventListener("submit", function (event) {

            event.preventDefault();

            const nim = document.getElementById("followupNim").value;
            const tindakan = document.getElementById("actionDescription").value;
            const tenggat = document.getElementById("deadline").value;
            const status = document.getElementById("followupStatus").value;

            if (!tindakan.trim()) {
                alert("Tindakan pembimbing harus diisi.");
                return;
            }

            if (!tenggat) {
                alert("Tentukan tanggal tenggat terlebih dahulu.");
                return;
            }

            const konfirmasi = confirm(
                "Simpan tindak lanjut untuk " +
                mahasiswaData[nim].nama + "?"
            );

            if (!konfirmasi) return;

            // Saat ini masih simulasi, belum masuk database.
            console.log({
                nim: nim,
                tindakan: tindakan,
                tenggat: tenggat,
                status: status,
                kirimCatatan: document.getElementById("sendNote").checked
            });

            alert(
                "Tindak lanjut berhasil divalidasi!\n\n" +
                "Mahasiswa: " + mahasiswaData[nim].nama +
                "\nStatus: " + status +
                "\n\nPenyimpanan database akan diintegrasikan selanjutnya."
            );

            tutupModal();

        });


    // RIWAYAT CATATAN
    document.getElementById("historyButton")
        .addEventListener("click", function () {
            historyModal.classList.add("show");
        });

    document.querySelector(".close-history")
        .addEventListener("click", function () {
            historyModal.classList.remove("show");
        });


    // DOWNLOAD LAPORAN CSV
    document.getElementById("exportReport")
        .addEventListener("click", function () {

            const csv = [
                ["Nama", "NIM", "Divisi", "Kehadiran", "Progres", "Kondisi"],

                ...Array.from(rows).map(row => [
                    row.cells[0].innerText.replace(/\n/g, " ").trim(),
                    row.dataset.nim,
                    row.dataset.division,
                    row.cells[2].innerText.replace(/\n/g, " ").trim(),
                    row.cells[3].innerText.replace(/\n/g, " ").trim(),
                    row.cells[4].innerText.trim()
                ])
            ];

            const content = "\uFEFF" + csv.map(row =>
                row.map(value =>
                    '"' + String(value).replace(/"/g, '""') + '"'
                ).join(",")
            ).join("\n");

            const blob = new Blob([content], {
                type: "text/csv;charset=utf-8;"
            });

            const url = URL.createObjectURL(blob);
            const link = document.createElement("a");

            link.href = url;
            link.download = "laporan_pengawasan_pkl.csv";
            link.click();

            URL.revokeObjectURL(url);

        });


    // ESC UNTUK MENUTUP POPUP
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {
            tutupModal();
            historyModal.classList.remove("show");
        }

    });

});
