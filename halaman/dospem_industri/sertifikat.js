
document.addEventListener("DOMContentLoaded", function () {
    const search = document.getElementById("searchStudent");
    const filter = document.getElementById("filterStatus");
    const rows = document.querySelectorAll("#studentRows tr");

    const studentSelect = document.getElementById("studentSelect");
    const number = document.getElementById("certificateNumber");
    const date = document.getElementById("issueDate");
    const signatory = document.getElementById("signatory");

    const fileInput = document.getElementById("certificateFile");
    const selectedFile = document.getElementById("selectedFile");
    const uploadArea = document.getElementById("uploadArea");

    let pdfUrl = null;

    // FILTER TABEL
    function filterStudents() {
        const keyword = search.value.toLowerCase();
        const status = filter.value;

        rows.forEach(row => {
            const name = row.dataset.name;
            const nim = row.dataset.nim;
            const rowStatus = row.dataset.status;

            row.style.display =
                (name.includes(keyword) || nim.includes(keyword)) &&
                (!status || rowStatus === status)
                    ? ""
                    : "none";
        });
    }

    search.addEventListener("input", filterStudents);
    filter.addEventListener("change", filterStudents);

    // UPDATE PREVIEW
    function updatePreview() {
        const option = studentSelect.selectedOptions[0];

        document.getElementById("previewName").textContent =
            option.dataset.nama;

        document.getElementById("previewNim").textContent =
            option.dataset.nim;

        document.getElementById("previewNumber").textContent =
            number.value || "-";

        document.getElementById("previewSignatory").textContent =
            signatory.value || "-";

        if (date.value) {
            const d = new Date(date.value + "T00:00:00");

            document.getElementById("previewDate").textContent =
                d.toLocaleDateString("id-ID", {
                    day: "numeric",
                    month: "long",
                    year: "numeric"
                });
        }
    }

    studentSelect.addEventListener("change", updatePreview);
    number.addEventListener("input", updatePreview);
    date.addEventListener("change", updatePreview);
    signatory.addEventListener("input", updatePreview);

    // PILIH MAHASISWA DARI TABEL
    window.pilihMahasiswa = function (nim) {
        studentSelect.value = nim;
        updatePreview();

        document.getElementById("certificateForm")
            .scrollIntoView({ behavior: "smooth" });
    };

    // UPLOAD PDF
    function showFile(file) {
        if (!file) return;

        if (file.type !== "application/pdf") {
            alert("File harus berupa PDF.");
            fileInput.value = "";
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert("Ukuran maksimal file adalah 5 MB.");
            fileInput.value = "";
            return;
        }

        if (pdfUrl) URL.revokeObjectURL(pdfUrl);

        pdfUrl = URL.createObjectURL(file);

        document.getElementById("fileName").textContent = file.name;
        document.getElementById("fileSize").textContent =
            "PDF · " + (file.size / 1048576).toFixed(2) + " MB";

        document.getElementById("previewFileName").textContent =
            file.name;

        selectedFile.style.display = "flex";

        document.getElementById("pdfPreview").innerHTML = `
            <iframe
                src="${pdfUrl}"
                title="Pratinjau PDF"
                style="width:100%;height:420px;border:0">
            </iframe>
        `;

        document.getElementById("downloadPreview").disabled = false;
    }

    fileInput.addEventListener("change", function () {
        showFile(this.files[0]);
    });

    // DRAG AND DROP
    uploadArea.addEventListener("dragover", function (e) {
        e.preventDefault();
        uploadArea.classList.add("dragover");
    });

    uploadArea.addEventListener("dragleave", function () {
        uploadArea.classList.remove("dragover");
    });

    uploadArea.addEventListener("drop", function (e) {
        e.preventDefault();
        uploadArea.classList.remove("dragover");

        const file = e.dataTransfer.files[0];
        if (!file) return;

        const transfer = new DataTransfer();
        transfer.items.add(file);
        fileInput.files = transfer.files;

        showFile(file);
    });

    // HAPUS FILE
    document.getElementById("removeFile").addEventListener("click", function () {
        fileInput.value = "";

        if (pdfUrl) {
            URL.revokeObjectURL(pdfUrl);
            pdfUrl = null;
        }

        selectedFile.style.display = "none";
        document.getElementById("previewFileName").textContent =
            "Belum ada dokumen dipilih";

        document.getElementById("pdfPreview").innerHTML =
            "<p>Belum ada dokumen dipilih.</p>";

        document.getElementById("downloadPreview").disabled = true;
    });

    // DOWNLOAD PDF
    document.getElementById("downloadPreview")
        .addEventListener("click", function () {
            if (!pdfUrl) return;

            const a = document.createElement("a");
            a.href = pdfUrl;
            a.download = fileInput.files[0].name;
            a.click();
        });

    // DOWNLOAD DAFTAR CSV
    document.getElementById("downloadList")
        .addEventListener("click", function () {
            const csv = [
                ["Nama", "NIM", "Akhir PKL", "Nomor Sertifikat", "Status"],
                ...Array.from(rows).map(row => [
                    row.cells[0].innerText.replace(/\n/g, " ").trim(),
                    row.dataset.nim,
                    row.cells[1].innerText,
                    row.cells[2].innerText,
                    row.cells[3].innerText
                ])
            ];

            const content = "\uFEFF" + csv.map(r =>
                r.map(v => '"' + String(v).replace(/"/g, '""') + '"').join(",")
            ).join("\n");

            const blob = new Blob([content], {
                type: "text/csv;charset=utf-8;"
            });

            const url = URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = url;
            a.download = "daftar_penerima_sertifikat.csv";
            a.click();

            URL.revokeObjectURL(url);
        });

    // DEMO TOMBOL DRAF
    document.getElementById("saveDraft").addEventListener("click", function () {
        alert("Tampilan demo: fitur simpan draf akan dihubungkan ke database nanti.");
    });

    // FORM DEMO
    document.getElementById("certificateForm")
        .addEventListener("submit", function (e) {
            e.preventDefault();

            if (!fileInput.files.length) {
                alert("Pilih dokumen PDF terlebih dahulu.");
                return;
            }

            if (!document.getElementById("confirmIdentity").checked) {
                alert("Konfirmasi identitas mahasiswa terlebih dahulu.");
                return;
            }

            alert("Validasi berhasil! Proses penerbitan akan dihubungkan ke database nanti.");
        });

    updatePreview();
});
