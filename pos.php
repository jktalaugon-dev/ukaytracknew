<?php
require __DIR__ . '/includes/bootstrap.php';
require_login(array('admin', 'cashier'));
page_start('Point of sale', 'pos.php');
?>
<h1>Point of sale</h1>
<div class="pos">
  <section class="find" aria-label="Find a rack">
    <label for="q">Rack code or name</label>
    <input id="q" autocomplete="off" autofocus placeholder="Type a code or name, then press Enter">
    <p id="msg" class="note" role="status" hidden></p>
    <ul id="results" class="results"></ul>
  </section>
  <section class="slip" aria-label="Current sale">
    <p id="empty" class="muted">Nothing in the sale yet. Type a rack code or name, then press Enter.</p>
    <ul id="lines" class="lines"></ul>
    <div class="sum"><span>Subtotal</span><output id="subtotal">₱0.00</output></div>
    <div class="disc">
      <label for="dtype">Discount</label>
      <div class="discfields">
        <select id="dtype" aria-label="Discount type">
          <option value="none">None</option>
          <option value="percent">Percent (%)</option>
          <option value="amount">Amount (₱)</option>
        </select>
        <input id="dval" inputmode="decimal" autocomplete="off" placeholder="0" disabled aria-label="Discount value">
      </div>
    </div>
    <div class="sum" id="discrow" hidden><span>Discount</span><output id="discamt">-₱0.00</output></div>
    <div class="sum total"><span>Total</span><output id="total">₱0.00</output></div>
    <label for="paid">Amount paid</label>
    <input id="paid" inputmode="decimal" autocomplete="off" placeholder="0.00">
    <div class="sum"><span>Change</span><output id="change">₱0.00</output></div>
    <p id="paymsg" class="note err" role="alert" hidden></p>
    <div class="actions">
      <button id="pay" class="btn primary" type="button" disabled>Complete sale</button>
      <button id="clear" class="linklike" type="button">Clear sale</button>
    </div>
  </section>
</div>
<?php page_end('assets/pos.js'); ?>
