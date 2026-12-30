// Gives each cell its column name, so CSS can stack table rows on phones.
function labelTables() {
    document.querySelectorAll('table').forEach(table => {
        const headings = [...table.rows[0].cells].map(cell => cell.textContent.trim());
        [...table.rows].slice(1).forEach(row => {
            [...row.cells].forEach((cell, i) => cell.dataset.label = headings[i]);
        });
    });
}
labelTables();
