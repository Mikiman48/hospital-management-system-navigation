document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('registerForm');
    const btn = document.getElementById('registerNewUserBtn');
    const span = document.getElementsByClassName('close')[0];

    btn.onclick = () => {
        modal.style.display = 'block';
    }

    span.onclick = () => {
        modal.style.display = 'none';
    }

    window.onclick = (event) => {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }

    document.getElementById('search').addEventListener('input', function() {
        const filter = this.value.toUpperCase();
        const rows = document.querySelector("#usersTable tbody").rows;

        for (const row of rows) {
            const cells = row.cells;
            let match = false;
            for (const cell of cells) {
                if (cell.textContent.toUpperCase().includes(filter)) {
                    match = true;
                    break;
                }
            }
            row.style.display = match ? "" : "none";
        }
    });
});
