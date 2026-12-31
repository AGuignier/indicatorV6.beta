(function () {
    function initializeFluxForm() {
        const form = document.getElementById('fluxForm');
        if (!form) {
            return;
        }

        const config = window.fluxFormConfig || {};
        const typeInputs = Array.from(form.querySelectorAll('input[name="type"]'));
        const typeSections = Array.from(form.querySelectorAll('[data-flow-type]'));
        const schedule = document.getElementById('scheduleFields');
        const formActions = document.getElementById('fluxFormActions');
        const frequency = document.getElementById('frequence');
        const weekDay = document.getElementById('weekDayField');
        const monthDay = document.getElementById('monthDayField');
        const referenceMonth = document.getElementById('referenceMonthField');
        const confirmation = document.getElementById('type_change_confirme');
        const sftpPassword = document.getElementById('sftp_mot_de_passe');
        const jdbcDriver = document.getElementById('jdbc_driver');
        const jdbcUrl = document.getElementById('jdbc_url');
        const jdbcUser = document.getElementById('jdbc_utilisateur');
        const initialType = config.initialType ?? '';
        let previousType = initialType;

        function selectedType() {
            const selected = typeInputs.find(input => input.checked);
            return selected ? selected.value : initialType;
        }

        function setContainerState(container, visible, enabled) {
            container.hidden = !visible;
            container.querySelectorAll('input, select, textarea').forEach(field => {
                field.disabled = !visible || !enabled;
            });
        }

        function updateDriver(changeUrl) {
            const option = jdbcDriver.selectedOptions[0];
            const prefix = option.dataset.prefix || '';
            jdbcUrl.placeholder = option.dataset.placeholder || 'jdbc:...';
            jdbcUser.required = selectedType() === 'sql' && jdbcDriver.value !== 'sqlite';

            if (!changeUrl || !prefix) {
                return;
            }
            const currentPrefix = Array.from(jdbcDriver.options)
                .map(candidate => candidate.dataset.prefix || '')
                .find(candidate => candidate && jdbcUrl.value.startsWith(candidate));
            if (jdbcUrl.value === '' || currentPrefix) {
                const suffix = currentPrefix ? jdbcUrl.value.substring(currentPrefix.length) : '';
                jdbcUrl.value = prefix + suffix;
            }
        }

        function updateSchedule() {
            const automatic = ['sftp', 'sql'].includes(selectedType());
            const value = frequency.value;
            const monthly = ['mois', '2_mois', '3_mois', '4_mois', '6_mois', 'annee'].includes(value);
            schedule.hidden = !automatic;
            schedule.querySelectorAll('input, select').forEach(field => {
                field.disabled = !automatic;
            });
            setContainerState(weekDay, automatic && value === 'semaine', automatic);
            setContainerState(monthDay, automatic && monthly, automatic);
            setContainerState(referenceMonth, automatic && monthly && value !== 'mois', automatic);
        }

        function updateType() {
            const type = selectedType();
            formActions.hidden = type === '';
            typeSections.forEach(section => {
                setContainerState(section, section.dataset.flowType === type, true);
            });
            if (sftpPassword) {
                sftpPassword.required = type === 'sftp' && !(initialType === 'sftp' && config.hasSftpPassword);
            }
            updateDriver(false);
            updateSchedule();
        }

        function confirmTypeChange(nextType) {
            if (!config.edit || nextType === initialType) {
                confirmation.value = '0';
                return true;
            }
            const accepted = window.confirm(
                'Vous allez changer le type de ce flux. Les versions existantes seront conservées, '
                + 'mais les prochaines collectes utiliseront la nouvelle configuration. Continuer ?'
            );
            confirmation.value = accepted ? '1' : '0';
            return accepted;
        }

        typeInputs.forEach(input => {
            input.addEventListener('change', () => {
                const nextType = selectedType();
                if (nextType !== previousType && !confirmTypeChange(nextType)) {
                    typeInputs.forEach(candidate => {
                        candidate.checked = candidate.value === previousType;
                    });
                    updateType();
                    return;
                }
                previousType = nextType;
                updateType();
            });
        });

        jdbcDriver.addEventListener('change', () => updateDriver(true));
        frequency.addEventListener('change', updateSchedule);
        form.addEventListener('submit', event => {
            if (config.edit && selectedType() !== initialType && confirmation.value !== '1') {
                if (!confirmTypeChange(selectedType())) {
                    event.preventDefault();
                }
            }
        });

        updateType();
    }

    document.addEventListener('DOMContentLoaded', initializeFluxForm);
})();
