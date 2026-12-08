(function () {
  const search = document.getElementById('tableSearch');
  const table = document.getElementById('dataTable');
  if (search && table) {
    search.addEventListener('input', () => {
      const q = search.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach((tr) => {
        tr.style.display = tr.innerText.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }

  window.addBookingRow = function () {
    const tbody = document.getElementById('bulkBody');
    if (!tbody) return;
    const row = tbody.rows[0].cloneNode(true);
    row.querySelectorAll('input, select').forEach((el) => {
      if (el.tagName === 'SELECT') el.selectedIndex = 0;
      else el.value = el.type === 'date' ? new Date().toISOString().slice(0, 10) : '';
    });
    tbody.appendChild(row);
  };

  window.removeRow = function (btn) {
    const tbody = document.getElementById('bulkBody');
    if (tbody && tbody.rows.length > 1) btn.closest('tr').remove();
  };

  window.recalcGst = function () {
    const subtotal = parseFloat(document.getElementById('subtotal')?.value || 0);
    const percent = parseFloat(document.getElementById('gst_percent')?.value || 0);
    const type = document.getElementById('gst_type')?.value || 'IGST';
    const gst = +(subtotal * percent / 100).toFixed(2);
    const total = +(subtotal + gst).toFixed(2);
    const cgst = type === 'CGST_SGST' ? +(gst / 2).toFixed(2) : 0;
    const sgst = type === 'CGST_SGST' ? +(gst - cgst).toFixed(2) : 0;
    const igst = type === 'IGST' ? gst : 0;
    const set = (id, v) => { const n = document.getElementById(id); if (n) n.value = v.toFixed(2); };
    set('gst_amount', gst);
    set('cgst', cgst);
    set('sgst', sgst);
    set('igst', igst);
    set('total_amount', total);
    const preview = document.getElementById('gstPreview');
    if (preview) {
      preview.textContent = type === 'IGST'
        ? `IGST ${percent}% = ₹${igst.toFixed(2)} · Total ₹${total.toFixed(2)}`
        : `CGST ₹${cgst.toFixed(2)} + SGST ₹${sgst.toFixed(2)} · Total ₹${total.toFixed(2)}`;
    }
  };

  ['subtotal', 'gst_percent', 'gst_type', 'freight_amount'].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.addEventListener('input', () => {
      if (id === 'freight_amount') {
        const f = document.getElementById('subtotal');
        if (f) f.value = el.value;
      }
      window.recalcGst();
    });
    if (el) el.addEventListener('change', window.recalcGst);
  });
  window.recalcGst();
})();
