(() => {
  const { order, csrf, state, remote } = document.getElementById('payment').dataset;
  const message = document.getElementById('payment-message');
  const buttons = document.getElementById('paypal-buttons');
  const check = document.getElementById('check-payment');
  const cancel = document.getElementById('cancel-payment');
  let current = ['Awaiting approval', 'Verifying'].includes(state) ? remote : '';

  function showStatus(verifying) {
    buttons.hidden = verifying;
    check.hidden = !current;
    cancel.hidden = !current || verifying;
  }

  async function send(action, paypalOrder = current) {
    message.className = 'alert alert-info';
    message.textContent = action === 'capture' ? 'Confirming payment. Please keep this page open…' : 'Contacting PayPal…';
    check.disabled = cancel.disabled = true;
    try {
      const response = await fetch('paypal.php', {
        method: 'POST',
        body: new URLSearchParams({ action, order, csrf, paypalOrder })
      });
      const result = await response.json();
      message.textContent = result.message;
      if (['error', 'retry'].includes(result.state)) message.className = 'alert alert-warning';
      if (result.state === 'paid') {
        message.textContent = 'Payment received. Opening your receipt…';
        location.replace('checkout.php?pay=' + order);
      } else if (result.state === 'ready') {
        current = result.paypalOrder;
        showStatus(false);
        return current;
      } else if (result.state === 'retry') {
        current = '';
        showStatus(false);
      } else if (current && result.state === 'check') {
        showStatus(true);
      }
    } catch {
      message.textContent = 'Connection interrupted. Reload this order to check payment.';
    } finally {
      check.disabled = cancel.disabled = false;
    }
  }

  showStatus(state === 'Verifying');
  check.onclick = () => send('check');
  if (state === 'Verifying') send('check');
  cancel.onclick = () => send('cancel');
  function unavailable() {
    message.textContent = 'PayPal could not open. Reload this page or resume from your cart.';
  }
  if (!window.paypal) return unavailable();
  paypal.Buttons({
    fundingSource: paypal.FUNDING.PAYPAL,
    createOrder: () => send('create'),
    onApprove: data => send('capture', data.orderID),
    onCancel: data => send('cancel', data?.orderID || current),
    onError: unavailable
  }).render('#paypal-buttons').catch(unavailable);
})();
