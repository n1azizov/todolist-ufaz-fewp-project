(function () {
  const search = document.getElementById('tagSearch');
  const labels = Array.from(document.querySelectorAll('[data-tag-option]'));
  const empty = document.getElementById('noTags');
  const customTags = document.getElementById('customTags');
  const tagInput = document.getElementById('newTagInput');
  const tagFeedback = document.getElementById('tagAddFeedback');
  const colorHexInput = document.getElementById('colorHexInput');
  const newColorHex = document.getElementById('newColorHex');
  const newColorName = document.getElementById('newColorName');
  const newColorNameInput = document.getElementById('newColorNameInput');
  const colorPicker = document.getElementById('colorPicker');
  const newColorChoice = document.getElementById('newColorChoice');
  const newColorSwatch = document.getElementById('newColorSwatch');
  const newColorLabel = document.getElementById('newColorLabel');
  const colorMessage = document.getElementById('colorMessage');
  const colorRadios = Array.from(document.querySelectorAll('input[name="color_id"]'));
  const removeColor = document.getElementById('removeColor');

  function filterTags() {
    const query = search.value.trim().toLocaleLowerCase();
    let count = 0;
    labels.forEach(label => {
      const match = label.querySelector('.tag-name').textContent.toLocaleLowerCase().includes(query);
      label.hidden = !match;
      if (match) count++;
    });
    empty.hidden = count !== 0;
  }
  function addTags(rawValue) {
    const names = rawValue.split(',').map(name => name.trim()).filter(Boolean);
    if (!names.length) return;
    let added = 0, selected = 0, rejected = 0;
    names.forEach(name => {
      if (Array.from(name).length > 25) { rejected++; return; }
      const key = name.toLocaleLowerCase();
      const existing = labels.find(label => label.querySelector('.tag-name').textContent.trim().toLocaleLowerCase() === key);
      if (existing) {
        const checkbox = existing.querySelector('input');
        if (!checkbox.checked) { checkbox.checked = true; selected++; }
        return;
      }
      const duplicate = Array.from(customTags.querySelectorAll('input[type=hidden]')).some(input => input.value.trim().toLocaleLowerCase() === key);
      if (duplicate) return;
      if (customTags.querySelectorAll('input[type=hidden]').length >= 10) { rejected++; return; }
      const chip = document.createElement('span'); chip.className = 'tag-chip custom-tag-chip';
      const chipLabel = document.createElement('span'); chipLabel.textContent = name;
      const hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.name = 'new_tags[]'; hidden.value = name;
      const remove = document.createElement('button'); remove.type = 'button'; remove.textContent = '×'; remove.setAttribute('aria-label', 'Remove ' + name + ' tag');
      chip.append(chipLabel, hidden, remove); customTags.append(chip); added++;
    });
    tagInput.value = '';
    tagFeedback.textContent = rejected ? 'Some tags were skipped. Use 25 characters per tag and add up to 10 new tags.' :
      (added || selected) ? (added + selected) + ' tag' + (added + selected === 1 ? '' : 's') + ' added or selected.' : 'Those tags are already selected.';
  }
  tagInput.addEventListener('input', () => {
    if (tagInput.value.includes(',')) {
      const lastComma = tagInput.value.lastIndexOf(',');
      const complete = tagInput.value.slice(0, lastComma);
      const remainder = tagInput.value.slice(lastComma + 1);
      addTags(complete);
      tagInput.value = remainder;
    }
  });
  search.addEventListener('input', filterTags);
  labels.forEach(label => label.querySelector('input').addEventListener('change', () => {
    label.setAttribute('aria-pressed', label.querySelector('input').checked ? 'true' : 'false');
  }));
  document.getElementById('addTagButton').addEventListener('click', () => addTags(tagInput.value));
  tagInput.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); addTags(tagInput.value); } });
  customTags.addEventListener('click', event => { if (event.target.closest('button')) { event.target.closest('.custom-tag-chip').remove(); tagFeedback.textContent = 'Tag removed.'; } });
  colorPicker.addEventListener('input', () => { colorHexInput.value = colorPicker.value.toUpperCase(); });
  colorHexInput.addEventListener('input', () => {
    if (/^#[0-9a-f]{6}$/i.test(colorHexInput.value)) colorPicker.value = colorHexInput.value;
  });
  document.getElementById('addColorButton').addEventListener('click', () => {
    const name = newColorNameInput.value.trim();
    if (!name) { colorMessage.textContent = 'Give the new color a name first.'; newColorNameInput.focus(); return; }
    if (Array.from(name).length > 25) { colorMessage.textContent = 'Color names can be up to 25 characters.'; return; }
    if (!/^#[0-9a-f]{6}$/i.test(colorHexInput.value)) { colorMessage.textContent = 'Enter a valid hex color such as #59708A.'; colorHexInput.focus(); return; }
    newColorHex.value = colorHexInput.value.toUpperCase();
    colorPicker.value = newColorHex.value;
    newColorName.value = name;
    newColorSwatch.style.setProperty('--swatch', newColorHex.value);
    newColorLabel.textContent = name;
    newColorChoice.hidden = false;
    colorRadios.forEach(radio => { radio.checked = radio.value === 'custom'; });
    removeColor.hidden = false;
    colorMessage.textContent = 'New color selected. It will be saved with the task.';
  });
  colorRadios.forEach(radio => radio.addEventListener('change', () => {
    if (!radio.checked) return;
    if (radio.value !== 'custom') {
      newColorHex.value = ''; newColorName.value = ''; newColorChoice.hidden = true;
      newColorNameInput.value = ''; removeColor.hidden = radio.value === '';
      colorMessage.textContent = 'Choose a swatch, or add a color with your own name.';
    }
  }));
  removeColor.addEventListener('click', () => {
    newColorHex.value = ''; newColorName.value = ''; newColorNameInput.value = '';
    newColorChoice.hidden = true; colorRadios.forEach(radio => { radio.checked = radio.value === ''; });
    removeColor.hidden = true; colorMessage.textContent = 'No color selected.';
  });
  filterTags();
})();
