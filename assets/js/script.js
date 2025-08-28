// Мультиселект для вибору жанрів
class MultiSelectTag {
    constructor(selectElement, options = {}) {
        this.selectElement = selectElement;
        this.options = Object.assign({
            rounded: false,
            shadow: false,
            placeholder: 'Select options'
        }, options);
        
        this.init();
    }
    
    init() {
        // Приховуємо оригінальний select
        this.selectElement.style.display = 'none';
        
        // Створюємо контейнер для мультиселекту
        const container = document.createElement('div');
        container.className = 'multiselect-dropdown';
        if (this.options.rounded) container.classList.add('rounded');
        if (this.options.shadow) container.classList.add('shadow');
        
        // Створюємо заголовок для випадаючого списку
        const heading = document.createElement('div');
        heading.className = 'dropdown-heading';
        heading.textContent = this.options.placeholder;
        
        // Створюємо іконку для заголовка
        const chevron = document.createElement('span');
        chevron.innerHTML = '&#9660;';
        heading.appendChild(chevron);
        
        // Створюємо контейнер для випадаючого списку
        const dropdownContent = document.createElement('div');
        dropdownContent.className = 'dropdown-content';
        
        // Створюємо поле пошуку
        const searchContainer = document.createElement('div');
        searchContainer.className = 'search-container';
        
        const searchInput = document.createElement('input');
        searchInput.type = 'text';
        searchInput.placeholder = 'Пошук...';
        searchContainer.appendChild(searchInput);
        
        dropdownContent.appendChild(searchContainer);
        
        // Додаємо опції до випадаючого списку
        const options = Array.from(this.selectElement.options);
        options.forEach(option => {
            if (option.value) {
                const item = document.createElement('div');
                item.className = 'dropdown-item';
                item.textContent = option.textContent;
                item.dataset.value = option.value;
                
                if (option.selected) {
                    item.classList.add('selected');
                }
                
                item.addEventListener('click', () => {
                    item.classList.toggle('selected');
                    option.selected = !option.selected;
                    this.updateSelectedItems();
                    this.updateHeading();
                });
                
                dropdownContent.appendChild(item);
            }
        });
        
        // Контейнер для вибраних елементів
        const selectedItemsContainer = document.createElement('div');
        selectedItemsContainer.className = 'selected-items';
        
        // Додаємо все до контейнера
        container.appendChild(heading);
        container.appendChild(selectedItemsContainer);
        container.appendChild(dropdownContent);
        
        // Вставляємо контейнер після оригінального select
        this.selectElement.parentNode.insertBefore(container, this.selectElement.nextSibling);
        
        // Обробник кліку для заголовка
        heading.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdownContent.classList.toggle('show');
        });
        
        // Обробник пошуку
        searchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const items = dropdownContent.querySelectorAll('.dropdown-item');
            
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(searchTerm) ? 'block' : 'none';
            });
        });
        
        // Закриваємо випадаючий список при кліку поза ним
        document.addEventListener('click', (e) => {
            if (!container.contains(e.target)) {
                dropdownContent.classList.remove('show');
            }
        });
        
        // Оновлюємо вибрані елементи
        this.updateSelectedItems();
        this.updateHeading();
    }
    
    updateSelectedItems() {
        const container = this.selectElement.nextElementSibling;
        const selectedItemsContainer = container.querySelector('.selected-items');
        const selectedOptions = Array.from(this.selectElement.selectedOptions);
        
        selectedItemsContainer.innerHTML = '';
        
        if (selectedOptions.length > 0) {
            selectedOptions.forEach(option => {
                const item = document.createElement('div');
                item.className = 'selected-item';
                item.textContent = option.textContent;
                
                const remove = document.createElement('span');
                remove.className = 'remove';
                remove.innerHTML = '&times;';
                
                remove.addEventListener('click', (e) => {
                    e.stopPropagation();
                    option.selected = false;
                    this.updateSelectedItems();
                    this.updateHeading();
                    
                    // Оновлюємо відповідний елемент у випадаючому списку
                    const dropdownItems = container.querySelectorAll('.dropdown-item');
                    dropdownItems.forEach(dropdownItem => {
                        if (dropdownItem.dataset.value === option.value) {
                            dropdownItem.classList.remove('selected');
                        }
                    });
                });
                
                item.appendChild(remove);
                selectedItemsContainer.appendChild(item);
            });
        }
    }
    
    updateHeading() {
        const container = this.selectElement.nextElementSibling;
        const heading = container.querySelector('.dropdown-heading');
        const selectedOptions = Array.from(this.selectElement.selectedOptions);
        
        if (selectedOptions.length > 0) {
            heading.textContent = `Обрано: ${selectedOptions.length}`;
        } else {
            heading.textContent = this.options.placeholder;
        }
        
        // Додаємо іконку знову (бо ми її перезаписали textContent)
        const chevron = document.createElement('span');
        chevron.innerHTML = '&#9660;';
        heading.appendChild(chevron);
    }
}
 
// Ініціалізація всіх мультиселектів на сторінці
document.addEventListener('DOMContentLoaded', function() {
    const multiSelects = document.querySelectorAll('select[multiple]');
    multiSelects.forEach(select => {
        new MultiSelectTag(select, {
            rounded: true,
            shadow: true,
            placeholder: 'Оберіть опції'
        });
    });
});