document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const priorityFilter = document.getElementById('priorityFilter');
    const statusFilter = document.getElementById('statusFilter');

    function filterTasks() {
        const searchTerm = searchInput.value.toLowerCase();
        const priorityValue = priorityFilter.value;
        const statusValue = statusFilter.value;
        
        // Get fresh list of tasks each time we filter to ensure we include any newly added tasks
        const tasks = document.querySelectorAll('.task');

        tasks.forEach(task => {
            const titleElement = task.querySelector('h3');
            const descriptionElement = task.querySelector('p');
            
            // Safely get text content, handling cases where elements might not exist
            const title = titleElement ? titleElement.textContent.toLowerCase() : '';
            const description = descriptionElement ? descriptionElement.textContent.toLowerCase() : '';
            const priority = task.getAttribute('data-priority') || '';
            const status = task.getAttribute('data-status') || 'pending';

            const matchesSearch = searchTerm === '' || 
                                 title.includes(searchTerm) || 
                                 description.includes(searchTerm);
            const matchesPriority = !priorityValue || priority === priorityValue;
            const matchesStatus = !statusValue || status === statusValue;

            task.style.display = (matchesSearch && matchesPriority && matchesStatus) ? '' : 'none';
        });

        // Check for overdue tasks
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        tasks.forEach(task => {
            const dueDateElement = task.querySelector('.due-date');
            if (dueDateElement) {
                const dueDate = new Date(dueDateElement.textContent.replace('Due: ', ''));
                if (dueDate < today && !task.classList.contains('completed')) {
                    task.classList.add('overdue');
                }
            }
        });
    }

    // Add event listeners for real-time filtering
    searchInput.addEventListener('input', filterTasks);
    priorityFilter.addEventListener('change', filterTasks);
    statusFilter.addEventListener('change', filterTasks);

    // Initial filter to check for overdue tasks
    filterTasks();
});