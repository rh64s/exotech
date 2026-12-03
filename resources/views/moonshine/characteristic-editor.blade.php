<div x-data="{
    rows: @js($rows),
    types: @js($types),
    nextKey: {{ count($rows) }},
    init() { this.rows.forEach((row, index) => row.key = index) },
    add() { this.rows.push({ key: this.nextKey++, characteristic_id: '', value: '' }) },
}">
    <input type="hidden" :name="'characteristics_submitted'" value="1">

    @foreach ($messages->unique() as $message)
        <p role="alert">{{ $message }}</p>
    @endforeach

    <template x-for="(row, index) in rows" :key="row.key">
        <fieldset class="form-group">
            <label>
                Характеристика
                <select class="form-select" :name="`characteristics[${index}][characteristic_id]`"
                    x-model="row.characteristic_id" @change="row.value = ''" required>
                    <option value="">Выберите характеристику</option>
                    @foreach ($characteristics as $characteristic)
                        <option value="{{ $characteristic->id }}"
                            :disabled="row.characteristic_id !== $el.value && rows.some(other => other.characteristic_id === $el.value)">
                            {{ $characteristic->name }}{{ filled($characteristic->unit) ? ' ('.$characteristic->unit.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>

            <template x-if="types[row.characteristic_id] === 'string'">
                <label>
                    Значение
                    <textarea class="form-textarea" :name="`characteristics[${index}][value]`" x-model="row.value" required></textarea>
                </label>
            </template>
            <template x-if="['int', 'float'].includes(types[row.characteristic_id])">
                <label>
                    Значение
                    <input class="form-input" type="number" :step="types[row.characteristic_id] === 'int' ? '1' : 'any'"
                        :name="`characteristics[${index}][value]`" x-model="row.value" required>
                </label>
            </template>
            <template x-if="types[row.characteristic_id] === 'bool'">
                <label>
                    Значение
                    <select class="form-select" :name="`characteristics[${index}][value]`" x-model="row.value" required>
                        <option value="">Выберите значение</option>
                        <option value="1">Да</option>
                        <option value="0">Нет</option>
                    </select>
                </label>
            </template>
            <button type="button" class="btn" @click="rows.splice(index, 1)">Удалить характеристику</button>
        </fieldset>
    </template>

    @if ($characteristics->isEmpty())
        <p>В справочнике пока нет характеристик.</p>
    @else
        <button type="button" class="btn" @click="add()" :disabled="rows.length >= {{ $characteristics->count() }}">
            Добавить характеристику
        </button>
    @endif
</div>
