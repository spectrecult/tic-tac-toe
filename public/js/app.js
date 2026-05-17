document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('modeSelect');
    const standardConfig = document.getElementById('standardConfig');
    const tournamentConfig = document.getElementById('tournamentConfig');
    const diffGroup = document.getElementById('diffGroup');
    const p2Group = document.getElementById('p2Group');
    const setupForm = document.querySelector('.setup-form');

    if (modeSelect) {
        modeSelect.addEventListener('change', function () {
            const mode = this.value;

            if (mode === 'tournament') {
                standardConfig.style.display = 'none';
                tournamentConfig.style.display = 'block';
            } else {
                standardConfig.style.display = 'block';
                tournamentConfig.style.display = 'none';

                if (mode === 'ai') {
                    diffGroup.style.display = 'block';
                    p2Group.style.display = 'none';
                } else {
                    diffGroup.style.display = 'none';
                    p2Group.style.display = 'block';
                }
            }
        });
    }

    if (setupForm) {
        setupForm.addEventListener('submit', function (e) {
            const mode = modeSelect.value;

            if (mode === 'tournament') {
                const tName = document.querySelector('input[name="t_name"]').value.trim();
                const p1 = document.querySelector('input[name="t_p1"]').value.trim();
                const p2 = document.querySelector('input[name="t_p2"]').value.trim();
                const p3 = document.querySelector('input[name="t_p3"]').value.trim();
                const p4 = document.querySelector('input[name="t_p4"]').value.trim();

                if (!tName || !p1 || !p2 || !p3 || !p4) {
                    e.preventDefault();
                    alert('Будь ласка, заповніть назву турніру та імена всіх 4 учасників!');
                    return;
                }

                const names = [p1, p2, p3, p4];
                const duplicates = names.filter((item, index) => names.indexOf(item) !== index);
                if (duplicates.length > 0) {
                    e.preventDefault();
                    alert('Імена учасників турніру мають бути унікальними!');
                }
            } else {
                const p1Name = document.querySelector('input[name="p1_name"]').value.trim();
                if (!p1Name) {
                    e.preventDefault();
                    alert('Введіть ім\'я Гравця 1!');
                    return;
                }

                if (mode === 'pvp') {
                    const p2Name = document.querySelector('input[name="p2_name"]').value.trim();
                    if (!p2Name) {
                        e.preventDefault();
                        alert('Введіть ім\'я Гравця 2!');
                        return;
                    }
                    if (p1Name === p2Name) {
                        e.preventDefault();
                        alert('Гравці повинні мати різні імена!');
                    }
                }
            }
        });
    }

    const cells = document.querySelectorAll('.cell.free');
    cells.forEach(cell => {
        cell.addEventListener('mouseenter', function () {
            const currentTurnElement = document.querySelector('.game-header p');
            if (currentTurnElement) {
                const isX = currentTurnElement.textContent.includes('(X)');
                this.style.backgroundColor = isX ? 'rgba(231, 76, 60, 0.1)' : 'rgba(52, 152, 219, 0.1)';
            }
        });

        cell.addEventListener('mouseleave', function () {
            this.style.backgroundColor = '';
        });
    });
});