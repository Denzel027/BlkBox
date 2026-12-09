document.querySelectorAll('img').forEach(function (img) {
  function hide() { img.style.display = 'none'; }
  img.addEventListener('error', hide);
  if (img.complete && img.naturalWidth === 0) hide();
});

document.querySelectorAll('.password button').forEach(function (button) {
  button.addEventListener('click', function () {
    var input = button.previousElementSibling;
    var hidden = input.type === 'password';
    input.type = hidden ? 'text' : 'password';
    button.textContent = hidden ? 'Hide' : 'Show';
  });
});