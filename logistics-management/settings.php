<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ([
        'company_name','company_address','company_phone','company_email','gstin',
        'gst_percent','gst_type','bank_name','bank_branch','account_name','account_no','ifsc','upi',
        'invoice_prefix','booking_prefix'
    ] as $key) {
        save_setting($key, $_POST[$key] ?? '');
    }
    flash('ok', 'GST, company and bank details saved.');
    redirect('settings.php');
}
$page_title = 'GST & Bank Details';
include __DIR__ . '/includes/header.php';
$val = fn($k, $d='') => h(setting($k, $d));
?>
<div class="grid-2">
  <div class="card">
    <h3><?= t('Company & GST') ?></h3>
    <form method="post" class="stack">
      <label><?= t('Company name') ?></label><input name="company_name" value="<?= $val('company_name') ?>">
      <label><?= t('Address') ?></label><textarea name="company_address"><?= $val('company_address') ?></textarea>
      <label><?= t('Phone') ?></label><input name="company_phone" value="<?= $val('company_phone') ?>">
      <label><?= t('Email') ?></label><input name="company_email" value="<?= $val('company_email') ?>">
      <label><?= t('GSTIN') ?></label><input name="gstin" value="<?= $val('gstin') ?>">
      <label><?= t('Default GST %') ?></label><input name="gst_percent" value="<?= $val('gst_percent','18') ?>">
      <label><?= t('Default GST type') ?></label>
      <select name="gst_type">
        <option value="IGST" <?= setting('gst_type')==='IGST'?'selected':'' ?>><?= t('IGST (inter-state)') ?></option>
        <option value="CGST_SGST" <?= setting('gst_type')==='CGST_SGST'?'selected':'' ?>><?= t('CGST + SGST (intra-state)') ?></option>
      </select>
      <label><?= t('Booking prefix') ?></label><input name="booking_prefix" value="<?= $val('booking_prefix','BK') ?>">
      <label><?= t('Invoice prefix') ?></label><input name="invoice_prefix" value="<?= $val('invoice_prefix','INV') ?>">
      <h3><?= t('Bank details (printed on invoice)') ?></h3>
      <label><?= t('Bank') ?></label><input name="bank_name" value="<?= $val('bank_name') ?>">
      <label><?= t('Branch') ?></label><input name="bank_branch" value="<?= $val('bank_branch') ?>">
      <label><?= t('Account name') ?></label><input name="account_name" value="<?= $val('account_name') ?>">
      <label><?= t('Account no') ?></label><input name="account_no" value="<?= $val('account_no') ?>">
      <label><?= t('IFSC') ?></label><input name="ifsc" value="<?= $val('ifsc') ?>">
      <label><?= t('UPI') ?></label><input name="upi" value="<?= $val('upi') ?>">
      <button class="btn" type="submit"><?= t('Save settings') ?></button>
    </form>
  </div>
  <div class="card">
    <h3><?= t('How GST is applied') ?></h3>
    <p><?= t('Freight subtotal × GST % = tax. Inter-state bookings use IGST. Same-state bookings split the tax equally into CGST and SGST. Invoice totals, dashboard revenue and Excel exports all use the stored tax breakdown.') ?></p>
    <p><?= t('Print any invoice and choose Save as PDF in the browser print dialog for a PDF copy. Excel uses a spreadsheet download from each module.') ?></p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
