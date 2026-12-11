<x-filament-panels::page>
    @include('filament.pages.partials.system-gradient-page-header-styles')
    <style>
        .holiday-page {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 360px;
            gap: 24px;
        }

        .holiday-card {
            border: 1px solid #1e293b;
            border-top: 3px solid #2563eb;
            border-radius: 12px;
            padding: 18px;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        }

        .holiday-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
            color: #f8fafc;
        }

        .holiday-button {
            border: 1px solid #233554;
            border-radius: 8px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 650;
            background: #132038;
            color: #e2e8f0;
            transition: all 0.14s ease;
        }

        .holiday-button:hover {
            background: rgba(37, 99, 235, 0.22);
            border-color: rgba(96, 165, 250, 0.5);
            color: #ffffff;
        }

        .holiday-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: white;
            width: 100%;
        }

        .holiday-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }

        .holiday-calendar {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .holiday-calendar-wrap {
            width: 100%;
            overflow: hidden;
            border-radius: 8px;
        }

        .holiday-calendar th,
        .holiday-calendar td {
            border: 1px solid #1e293b;
            vertical-align: top;
        }

        .holiday-calendar th {
            padding: 10px 6px;
            text-align: center;
            font-size: 11px;
            font-weight: 750;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background: #16243d;
            color: #93c5fd;
        }

        .holiday-day {
            min-height: 92px;
            width: 100%;
            display: block;
            padding: 8px;
            text-align: left;
            color: #f8fafc;
            transition: background 0.12s ease;
        }

        .holiday-day:hover {
            background: rgba(37, 99, 235, 0.1);
        }

        .holiday-muted {
            opacity: .42;
        }

        .holiday-selected {
            outline: 2px solid #3b82f6;
            outline-offset: -2px;
        }

        .holiday-number {
            display: inline-flex;
            width: 28px;
            height: 28px;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            font-weight: 700;
        }

        .holiday-today {
            background: #2563eb;
            color: white;
        }

        .holiday-badge {
            margin-top: 8px;
            border-radius: 7px;
            background: rgba(245, 158, 11, .18);
            color: #fbbf24;
            padding: 6px;
            font-size: 12px;
            line-height: 1.25;
            overflow: hidden;
        }

        .holiday-stack {
            display: grid;
            gap: 20px;
        }

        .holiday-form {
            display: grid;
            gap: 12px;
        }

        .holiday-field label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 650;
            color: #cbd5e1;
        }

        .holiday-field input,
        .holiday-field select,
        .holiday-field textarea {
            width: 100%;
            border: 1px solid #233554;
            border-radius: 8px;
            padding: 8px 10px;
            background: #132038;
            color: #f8fafc;
            outline: none;
        }

        .holiday-field input:focus,
        .holiday-field select:focus,
        .holiday-field textarea:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
        }

        .holiday-list {
            display: grid;
            gap: 10px;
        }

        .holiday-list-item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            border: 1px solid #1e293b;
            background: #132038;
            border-radius: 8px;
            padding: 10px 12px;
        }

        @media (max-width: 1100px) {
            .holiday-page {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .holiday-card {
                padding: 12px;
            }

            .holiday-toolbar {
                gap: 8px;
            }

            .holiday-toolbar h2 {
                font-size: 17px !important;
                text-align: center;
            }

            .holiday-day {
                min-height: 72px;
                padding: 5px;
            }

            .holiday-calendar th {
                padding: 7px 2px;
                font-size: 11px;
            }

            .holiday-number {
                width: 24px;
                height: 24px;
                font-size: 12px;
            }

            .holiday-badge {
                margin-top: 5px;
                padding: 4px;
                font-size: 10px;
                line-height: 1.15;
                display: block;
                white-space: nowrap;
                text-overflow: ellipsis;
            }

            .holiday-badge br {
                display: none;
            }

            .holiday-badge strong {
                font-weight: 700;
            }
        }

        @media (max-width: 430px) {
            .holiday-toolbar {
                flex-wrap: wrap;
            }

            .holiday-toolbar h2 {
                order: -1;
                width: 100%;
            }

            .holiday-button {
                flex: 1;
                padding: 7px 8px;
                font-size: 12px;
            }

            .holiday-day {
                min-height: 56px;
                padding: 4px;
            }

            .holiday-calendar th {
                font-size: 10px;
            }

            .holiday-number {
                width: 22px;
                height: 22px;
                font-size: 11px;
            }

            .holiday-badge {
                width: 8px;
                height: 8px;
                margin-top: 6px;
                padding: 0;
                border-radius: 999px;
                color: transparent;
            }

            .holiday-badge * {
                display: none;
            }
        }
    </style>

    <div class="holiday-page">
        <section class="holiday-card">
            <div class="holiday-toolbar">
                <button type="button" wire:click="previousMonth" class="holiday-button">Previous</button>
                <h2 style="font-size: 20px; font-weight: 700;">{{ $this->monthLabel }}</h2>
                <button type="button" wire:click="nextMonth" class="holiday-button">Next</button>
            </div>

            <div class="holiday-calendar-wrap">
            <table class="holiday-calendar">
                <thead>
                    <tr>
                        @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName)
                            <th>{{ $dayName }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (array_chunk($this->calendarDays, 7) as $week)
                        <tr>
                            @foreach ($week as $day)
                                <td>
                                    <button
                                        type="button"
                                        wire:click="selectDate('{{ $day['date'] }}')"
                                        class="holiday-day {{ $day['isCurrentMonth'] ? '' : 'holiday-muted' }} {{ $day['isSelected'] ? 'holiday-selected' : '' }}"
                                    >
                                        <span class="holiday-number {{ $day['isToday'] ? 'holiday-today' : '' }}">
                                            {{ $day['day'] }}
                                        </span>

                                        @if ($day['holidayTitle'])
                                            <div class="holiday-badge">
                                                <strong>{{ $day['holidayTitle'] }}</strong><br>
                                                {{ $day['holidayType'] }}
                                            </div>
                                        @endif
                                    </button>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </section>

        <aside class="holiday-stack">
            <section class="holiday-card">
                <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 6px;">Set Holiday</h3>
                <p style="font-size: 13px; color: #94a3b8; margin-bottom: 14px;">
                    {{ $this->calendarScopeLabel }} holiday. Saved dates repeat every year automatically.
                </p>

                <form wire:submit.prevent="saveHoliday" class="holiday-form">
                    <div class="holiday-field">
                        <label>Selected Date</label>
                        <input type="date" wire:model="selectedDate">
                    </div>

                    <div class="holiday-field">
                        <label>Holiday Type</label>
                        <select wire:model="holidayTypeId">
                            <option value="">Select type</option>
                            @foreach ($this->holidayTypes as $holidayType)
                                <option value="{{ $holidayType->id }}">
                                    {{ $holidayType->type }} ({{ $holidayType->rate }}%)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="holiday-field">
                        <label>Holiday Title</label>
                        <input type="text" wire:model="holidayTitle" placeholder="e.g., Independence Day">
                    </div>

                    <button type="submit" class="holiday-button holiday-primary">Save Holiday</button>
                </form>
            </section>

        </aside>
    </div>
</x-filament-panels::page>
