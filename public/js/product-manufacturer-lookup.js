const manufacturerLookup = document.getElementById('manufacturer-lookup');
const manufacturerLookupButton = document.getElementById('manufacturer-lookup-button');
const manufacturerSelect = document.getElementById('manufacturer');
const manufacturerStatus = document.getElementById('manufacturer-lookup-status');

async function searchManufacturers() {
    const term = manufacturerLookup.value.trim();
    if (!term) {
        manufacturerStatus.textContent = 'Enter the beginning of a manufacturer name.';
        return;
    }
    manufacturerLookupButton.disabled = true;
    manufacturerStatus.textContent = 'Searching...';
    try {
        const url = new URL(window.location.href);
        url.searchParams.set('manufacturer_search', term);
        const response = await fetch(url);
        if (!response.ok) throw new Error('Search failed');
        const matches = await response.json();
        const selected = manufacturerSelect.selectedOptions[0];
        const selectedValue = manufacturerSelect.value;
        manufacturerSelect.replaceChildren(new Option('Select a manufacturer', ''));
        if (selectedValue && !matches.some(match => String(match.pkey) === selectedValue)) {
            manufacturerSelect.add(new Option(selected.text, selectedValue));
        }
        for (const match of matches) {
            manufacturerSelect.add(new Option(match.manufacturer_name, String(match.pkey)));
        }
        manufacturerSelect.value = selectedValue;
        manufacturerStatus.textContent = matches.length === 0 ? 'No manufacturers found.' : `${matches.length} matches. Select a manufacturer.`;
    } catch {
        manufacturerStatus.textContent = 'Unable to search manufacturers. Please try again.';
    } finally {
        manufacturerLookupButton.disabled = false;
    }
}

manufacturerLookupButton.addEventListener('click', searchManufacturers);
manufacturerLookup.addEventListener('keydown', event => {
    if (event.key === 'Enter') {
        event.preventDefault();
        if (!manufacturerLookupButton.disabled) searchManufacturers();
    }
});
