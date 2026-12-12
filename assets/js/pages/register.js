(function () {
  'use strict';
  const birthdate = document.getElementById('reg-birthdate');
  const age = document.getElementById('reg-age');
  function updateAge() {
    age.value = '';
    if (!birthdate.value) return;
    const birth = new Date(birthdate.value + 'T00:00:00');
    const today = new Date();
    if (Number.isNaN(birth.getTime()) || birth > today) return;
    let years = today.getFullYear() - birth.getFullYear();
    if (today.getMonth() < birth.getMonth() || (today.getMonth() === birth.getMonth() && today.getDate() < birth.getDate())) years--;
    age.value = years;
  }
  birthdate?.addEventListener('input', updateAge);
  if (birthdate && age) updateAge();
})();
