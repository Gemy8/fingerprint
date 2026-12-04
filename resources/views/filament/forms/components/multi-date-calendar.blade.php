@php
    $fieldWrapperView = $getFieldWrapperView();
    $statePath = $getStatePath();
@endphp

<x-dynamic-component :component="$fieldWrapperView" :field="$field">
    <style>
        .employee-date-calendar { border: 1px solid #e2e8f0; border-radius: 16px; background: #fff; padding: 16px; direction: rtl; }
        .employee-date-calendar, .employee-date-calendar * { box-sizing: border-box; }
        .employee-date-calendar .employee-date-calendar__header { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
        .employee-date-calendar .employee-date-calendar__title { margin: 0; color: #312e81; font-size: 1rem; font-weight: 700; text-align: center; }
        .employee-date-calendar .employee-date-calendar__nav { border: 0; outline: none; box-shadow: none; border-radius: 10px; background: #c7d2fe; color: #312e81; cursor: pointer; font: inherit; font-size: .8125rem; font-weight: 600; line-height: 1.2; padding: 6px 16px; margin: 2px 3px; }
        .employee-date-calendar .employee-date-calendar__nav:hover { background: #a5b4fc; }
        .employee-date-calendar .employee-date-calendar__grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); grid-auto-flow: row; gap: 6px; align-items: stretch; justify-items: stretch; }
        .employee-date-calendar .employee-date-calendar__grid--weekdays { margin-bottom: 6px; }
        .employee-date-calendar .employee-date-calendar__weekday { align-items: center; color: #64748b; display: flex; font-size: .75rem; font-weight: 700; height: 28px; justify-content: center; overflow: hidden; padding: 0; white-space: nowrap; }
        .employee-date-calendar .employee-date-calendar__cell { display: block; height: 40px; min-width: 0; overflow: hidden; }
        .employee-date-calendar .employee-date-calendar__day { align-items: center; background: #f8fafc; border: 1px solid transparent; border-radius: 10px; color: #334155; cursor: pointer; display: flex; font: inherit; font-size: .875rem; font-weight: 600; height: 100%; justify-content: center; line-height: 1; padding: 0; transition: background .15s, border-color .15s, color .15s; width: 100%; }
        .employee-date-calendar .employee-date-calendar__day:hover { background: #eef2ff; border-color: #a5b4fc; }
        .employee-date-calendar .employee-date-calendar__day.is-selected { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        .employee-date-calendar .employee-date-calendar__day:focus-visible { outline: 2px solid #4338ca; outline-offset: 2px; }
        .employee-date-calendar .employee-date-calendar__summary { color: #64748b; font-size: .75rem; margin: 12px 0 0; }
        @media (max-width: 640px) {
            .employee-date-calendar { padding: 12px; }
            .employee-date-calendar .employee-date-calendar__nav { font-size: .75rem; padding: 6px 10px; }
            .employee-date-calendar .employee-date-calendar__weekday { font-size: .625rem; height: 24px; }
            .employee-date-calendar .employee-date-calendar__cell { height: 34px; }
            .employee-date-calendar .employee-date-calendar__day { font-size: .75rem; }
        }
    </style>
    <div
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            month: new Date().getMonth(),
            year: new Date().getFullYear(),
            weekDays: ['سبت', 'أحد', 'اثنين', 'ثلاثاء', 'أربع', 'خميس', 'جمعة'],
            init() {
                if (!Array.isArray(this.state)) this.state = [];

                const firstSelected = [...this.state].filter(Boolean).sort()[0];

                if (firstSelected) {
                    const [selectedYear, selectedMonth] = String(firstSelected).split('-').map(Number);

                    if (selectedYear && selectedMonth) {
                        this.year = selectedYear;
                        this.month = selectedMonth - 1;
                    }
                }
            },
            previousMonth() {
                if (this.month === 0) { this.month = 11; this.year--; } else { this.month--; }
            },
            nextMonth() {
                if (this.month === 11) { this.month = 0; this.year++; } else { this.month++; }
            },
            monthTitle() {
                return new Intl.DateTimeFormat('ar-EG', { month: 'long', year: 'numeric', numberingSystem: 'latn' })
                    .format(new Date(this.year, this.month, 1));
            },
            days() {
                const offset = (new Date(this.year, this.month, 1).getDay() + 1) % 7;
                const count = new Date(this.year, this.month + 1, 0).getDate();
                return Array.from({ length: offset + count }, (_, index) => index < offset ? null : index - offset + 1);
            },
            dateValue(day) {
                return `${this.year}-${String(this.month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            },
            isSelected(day) {
                return this.state.includes(this.dateValue(day));
            },
            toggle(day) {
                const date = this.dateValue(day);
                this.state = this.isSelected(day)
                    ? this.state.filter((selected) => selected !== date)
                    : [...this.state, date].sort();
            },
        }"
        class="employee-date-calendar"
    >
        <div class="employee-date-calendar__header">
            <button type="button" x-on:click="previousMonth()" class="employee-date-calendar__nav">الشهر السابق</button>
            <p x-text="monthTitle()" class="employee-date-calendar__title"></p>
            <button type="button" x-on:click="nextMonth()" class="employee-date-calendar__nav">الشهر التالي</button>
        </div>

        <div class="employee-date-calendar__grid employee-date-calendar__grid--weekdays">
            <template x-for="dayName in weekDays" :key="dayName">
                <div x-text="dayName" class="employee-date-calendar__weekday"></div>
            </template>
        </div>
        <div class="employee-date-calendar__grid">
            <template x-for="(day, index) in days()" :key="index">
                <div class="employee-date-calendar__cell">
                    <template x-if="day !== null">
                        <button
                            type="button"
                            x-on:click="toggle(day)"
                            x-text="day"
                            x-bind:class="{ 'is-selected': isSelected(day) }"
                            x-bind:aria-label="dateValue(day)"
                            x-bind:aria-pressed="isSelected(day)"
                            class="employee-date-calendar__day"
                        ></button>
                    </template>
                </div>
            </template>
        </div>

        <p class="employee-date-calendar__summary" x-show="state.length" x-text="`تم اختيار ${state.length} يوم`"></p>
    </div>
</x-dynamic-component>
