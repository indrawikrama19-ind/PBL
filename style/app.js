function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

function togglePassword() {
    const inp = document.getElementById('passwordInput');
    if (!inp) return;
    inp.type = inp.type === 'password' ? 'text' : 'password';
}

function fillDemo(email, pass) {
    document.getElementById('emailInput').value = email;
    document.getElementById('passwordInput').value = pass;
}

// Pencarian langsung pada tabel di halaman aktif
function filterTable(inputId, tableId) {
    const filter = document.getElementById(inputId).value.toLowerCase();
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
}

// Kalkulasi otomatis nilai terbobot Formulir F5
function hitungNilaiF5() {
    const bobot = {
        disiplin: 0.20,
        teknis: 0.20,
        kualitas: 0.20,
        tanggung_jawab: 0.15,
        komunikasi: 0.15,
        inisiatif: 0.10
    };
    let total = 0;
    for (const [key, b] of Object.entries(bobot)) {
        const val = parseFloat(document.getElementById('nilai_' + key)?.value || 0);
        const terbobot = val * b;
        const out = document.getElementById('terbobot_' + key);
        if (out) out.innerText = terbobot.toFixed(1).replace('.', ',');
        total += terbobot;
    }
    const totalEl = document.getElementById('total_nilai_f5');
    if (totalEl) totalEl.innerText = total.toFixed(1).replace('.', ',');
}
