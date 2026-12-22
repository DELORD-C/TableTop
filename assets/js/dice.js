import DiceBox from '@3d-dice/dice-box';
let diceBox;
let diceTimeout;

document.addEventListener('turbo:load', function () {
    // Turbo swaps the body on each visit: a new box per page
    if (document.getElementById('dice-box')) {
        diceBox = new DiceBox({
            container: "#dice-box",
            assetPath: "/assets/",
            theme: "diceOfRolling-fate",
            scale: 6,
            gravity: 4
        });
        diceBox.init();
    }
});

// <button data-dice="1d20"> rolls; add data-check="45" data-label="Force" for a d100 test under a value.
document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-dice]');
    if (!button || !diceBox) return;
    e.preventDefault();
    const check = button.dataset.checkInput ? document.querySelector(button.dataset.checkInput)?.value : button.dataset.check;
    rollDice(button.dataset.dice, check !== undefined ? { target: parseInt(check, 10), label: button.dataset.label } : null);
});

function rollDice(dice, check = null) {
    clearTimeout(diceTimeout);
    const result = document.getElementById('dice-result');
    document.getElementById('dices').style.opacity = 1;
    result.textContent = '';
    result.style.color = 'unset';

    new Audio('/assets/themes/dice.mp3').play().catch(() => {});

    diceBox.roll([dice]).then((results) => {
        let total = results.reduce((sum, r) => sum + r.value, 0);
        if (dice === '1d100' && total === 0) {
            total = 100;
        }

        let text = String(total);
        if (dice === '1d100') {
            // Critical success on 1-5, critical failure on 96-100; otherwise success when under the tested value
            const critical = total <= 5 ? 'success' : (total >= 96 ? 'failure' : null);
            const success = critical ? critical === 'success' : (check && total <= check.target);
            if (critical || check) {
                result.style.color = success ? '#2fb36b' : '#dc3545';
            }
            if (check) {
                text = `${check.label ?? ''} ${check.target} : ${total}\n${critical ? (success ? 'Réussite critique' : 'Échec critique') : (success ? 'Réussite' : 'Échec')}`;
            }
        }

        result.textContent = text;
        diceTimeout = setTimeout(function () {
            document.getElementById('dices').style.opacity = '0';
        }, check ? 4000 : 3000);
    });
}
