async function decryptBarcode(ciphertext) {
    // ... fetch seperti biasa ...
    const result = await res.json();
    if (result.status === 'success') {
        const data = result.data;
        // Tampilkan data di tabel ...
        // Tampilkan verifikasi langsung dari result.verification
        displayVerification(result.verification);
        addToHistory(data);
    }
}

function displayVerification(verification) {
    const statusEl = document.getElementById('verificationStatus');
    if (verification.status === 'match') {
        statusEl.innerHTML = '<div class="alert alert-success">✅ Data cocok dengan database.</div>';
    } else if (verification.status === 'partial_match') {
        let html = '<div class="alert alert-warning">⚠️ Data tidak sepenuhnya cocok:<br>';
        verification.differences.forEach(d => {
            html += `<strong>${d.field}</strong>: DB "${d.db}", QR "${d.qr}"<br>`;
        });
        html += '</div>';
        statusEl.innerHTML = html;
    } else {
        statusEl.innerHTML = '<div class="alert alert-danger">❌ Kode tidak terdaftar di database.</div>';
    }
}