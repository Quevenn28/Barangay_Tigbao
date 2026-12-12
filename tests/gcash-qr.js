const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync(require('node:path').join(__dirname, '../assets/js/pages/gcash-qr.js'), 'utf8');
function setup(auto) {
  const handlers = {};
  const dialog = {open:false, count:0, showModal(){ this.open=true; this.count++; }};
  const select = {value:'cash', addEventListener(type, handler){ handlers.change=handler; }};
  const button = {addEventListener(type, handler){ handlers.click=handler; }};
  vm.runInNewContext(source, {document:{
    addEventListener(type, handler){ handler(); },
    getElementById(){ return dialog; },
    querySelectorAll(selector){ return selector.startsWith('select') ? [select] : [button]; },
    querySelector(){ return auto ? {} : null; }
  }});
  return {dialog, select, handlers};
}
let page=setup(false);
page.handlers.change(); assert.equal(page.dialog.open,false);
page.select.value='gcash'; page.handlers.change(); assert.equal(page.dialog.open,true);
page.handlers.change(); assert.equal(page.dialog.count,1);
page.dialog.open=false; page.handlers.click(); assert.equal(page.dialog.open,true);
assert.equal(setup(true).dialog.open,true);
console.log('PASS: 5 QR interaction checks.');
