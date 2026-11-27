/**
 * AI-Based Schedule Calendar System
 * Integrates with OpenAI API for intelligent care schedules
 */

// Global state
let currentMonth = new Date().getMonth();
let currentYear = new Date().getFullYear();
let selectedDate = null;
let currentPlantData = null;
let scheduleData = {};
let fullScheduleDataBackup = {}; // Backup of complete schedule to prevent data loss
let aiInsights = {};
let isLoadingSchedule = false;
let isViewOnlyMode = false;
let isSavingSchedule = false;
let scheduleGenerationReady = false;

// Matches the Task Types legend circles in schedule-calendar-modal.blade.php.
const TASK_TYPE_COLORS = Object.freeze({
    'planting': '#6b9c5f',
    'sowing': '#6b9c5f',
    'planting-sowing': '#6b9c5f',
    'watering': '#2196f3',
    'fertilization': '#ff9800',
    'fertilizing': '#ff9800',
    'pruning': '#4caf50',
    'harvesting': '#f44336',
    'harvest': '#f44336',
    'pest-control': '#9c27b0',
    'pest': '#9c27b0',
    'care': '#00bcd4',
    'inspection': '#00bcd4',
    'care-inspection': '#00bcd4'
});

function normalizeTaskType(type) {
    return String(type || 'care')
        .trim()
        .toLowerCase()
        .replace(/&/g, 'and')
        .replace(/[\s_\/]+/g, '-')
        .replace(/[^a-z0-9-]/g, '')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '') || 'care';
}

function getTaskTypeColor(type) {
    const normalizedType = normalizeTaskType(type);
    return TASK_TYPE_COLORS[normalizedType] || TASK_TYPE_COLORS.care;
}

function getScheduleTaskCount(data) {
    return Object.keys(data || {})
        .filter(key => key !== '_ai_insights')
        .reduce((count, key) => count + (Array.isArray(data[key]) ? data[key].length : 0), 0);
}

function hasValidGeneratedSchedule() {
    return !!currentPlantData && getScheduleTaskCount(fullScheduleDataBackup) > 0;
}

function setScheduleGenerationStatus(message, { show = true, retry = false } = {}) {
    const status = document.getElementById('scheduleGenerationStatus');
    const text = document.getElementById('scheduleGenerationMessage');
    const retryBtn = document.getElementById('retryScheduleGenerationBtn');

    if (!status || !text) return;

    text.textContent = message || '';
    status.classList.toggle('hidden', !show);
    status.classList.toggle('is-error', !!retry);

    if (retryBtn) {
        retryBtn.classList.toggle('hidden', !retry);
    }
}

function updateSaveScheduleButtonState(label) {
    const saveBtn = document.getElementById('saveScheduleBtn');
    if (!saveBtn) return;

    if (isViewOnlyMode) {
        saveBtn.style.display = 'none';
        saveBtn.disabled = true;
        return;
    }

    const canSave = scheduleGenerationReady && hasValidGeneratedSchedule() && !isLoadingSchedule && !isSavingSchedule;

    saveBtn.style.display = 'block';
    saveBtn.disabled = !canSave;
    saveBtn.setAttribute('aria-disabled', String(!canSave));
    saveBtn.textContent = label || (isLoadingSchedule ? 'Generating schedule...' : (isSavingSchedule ? 'Saving...' : 'Save Schedule'));
}

/**
 * Initialize the schedule calendar with existing schedule data
 * @param {string} plantName - The name of the plant
 * @param {object} tasksData - Tasks grouped by date
 * @param {string} expectedHarvestDate - The expected harvest date (Y-m-d format)
 */
function openExistingScheduleCalendar(plantName, tasksData, expectedHarvestDate = null) {
    console.log('Opening existing schedule calendar:', { plantName, tasksData_keys_count: tasksData ? Object.keys(tasksData).length : 0, expectedHarvestDate });
    
    isViewOnlyMode = true; // Set view-only mode for existing schedules
    isLoadingSchedule = false;
    isSavingSchedule = false;
    scheduleGenerationReady = false;
    
    // Reset schedule data
    scheduleData = {};
    fullScheduleDataBackup = {}; // Reset backup
    
    // Sanity check: verify data structure
    let dataIssues = [];
    if (!tasksData) {
        dataIssues.push('tasksData is null or undefined');
    } else if (typeof tasksData !== 'object') {
        dataIssues.push(`tasksData is not an object (type: ${typeof tasksData})`);
    } else if (Object.keys(tasksData).length === 0) {
        dataIssues.push('tasksData is empty (no dates with tasks)');
    }
    
    if (dataIssues.length > 0) {
        console.warn('⚠️ Data issues detected:', dataIssues);
    }

    // Convert tasks data to schedule data format
    if (tasksData && typeof tasksData === 'object') {
        try {
            let totalTasksProcessed = 0;
            let invalidDates = [];
            
            Object.keys(tasksData).forEach(dateKey => {
                const tasks = tasksData[dateKey];
                
                // Validate date format
                if (!/^\d{4}-\d{2}-\d{2}$/.test(dateKey)) {
                    invalidDates.push(dateKey);
                    return;
                }
                
                if (Array.isArray(tasks) && tasks.length > 0) {
                    scheduleData[dateKey] = tasks.map(task => {
                        const completed = task.is_completed ?? task.completed ?? false;
                        return {
                            name: task.task_name || task.name || 'Task',
                            icon: task.task_icon || task.icon || '🌱',
                            type: task.task_type || task.type || 'care',
                            description: task.task_description || task.description || '',
                            id: task.id,
                            completed
                        };
                    });
                    totalTasksProcessed += tasks.length;
                }
            });
            
            // Create deep backup of complete schedule data
            fullScheduleDataBackup = JSON.parse(JSON.stringify(scheduleData));
            
            if (invalidDates.length > 0) {
                console.warn(`⚠️ Found ${invalidDates.length} invalid date keys:`, invalidDates.slice(0, 5));
            }
            
            console.log(' Schedule data processed:', { 
                total_dates_with_tasks: Object.keys(scheduleData).length,
                total_tasks: totalTasksProcessed,
                first_date: Object.keys(scheduleData).sort()[0],
                last_date: Object.keys(scheduleData).sort().pop(),
            });
        } catch (err) {
            console.error('Error processing tasks data:', err, tasksData);
        }
    }

    // Ensure harvest task is on the expected harvest date
    if (expectedHarvestDate) {
        if (!scheduleData[expectedHarvestDate]) {
            scheduleData[expectedHarvestDate] = [];
        }
        
        // Check if harvest date already has a harvesting task
        const hasHarvestTask = scheduleData[expectedHarvestDate].some(task => 
            task.type === 'harvesting' || task.name?.toLowerCase().includes('harvest')
        );
        
        // If no harvest task, add one
        if (!hasHarvestTask) {
            scheduleData[expectedHarvestDate].push({
                name: 'Harvest',
                icon: '🌾',
                type: 'harvesting',
                description: 'Harvest ripe produce at peak ripeness. Handle carefully to avoid damage.',
                id: 'harvest_' + expectedHarvestDate
            });
            console.log('Added harvest task to', expectedHarvestDate);
        }
    }

    // Find first date with tasks to set as initial selected date and calendar month
    const dateKeys = Object.keys(scheduleData).sort();
    console.log('Total dates with tasks:', dateKeys.length, 'First date:', dateKeys[0], 'Last date:', dateKeys[dateKeys.length - 1]);
    
    if (dateKeys.length > 0) {
        const firstTaskDate = dateKeys[0];
        const firstDate = new Date(firstTaskDate + 'T00:00:00');
        
        selectedDate = firstTaskDate;
        currentMonth = firstDate.getMonth();
        currentYear = firstDate.getFullYear();
        
        console.log('Calendar initialized with first task date:', firstTaskDate, `(${firstDate.toDateString()})`);
    } else {
        // Fallback to today if no tasks
        const today = new Date();
        selectedDate = null;
        currentMonth = today.getMonth();
        currentYear = today.getFullYear();
        console.warn('⚠️ No tasks found, using current month');
    }

    // Update modal header
    document.getElementById('modalPlantName').textContent = plantName;

    // Show calendar
    document.getElementById('scheduleCalendarModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Hide Save Schedule button for view-only mode
    const saveBtn = document.getElementById('saveScheduleBtn');
    if (saveBtn) {
        saveBtn.style.display = 'none';
        saveBtn.disabled = true;
    }
    setScheduleGenerationStatus('', { show: false });
    updateSaveScheduleButtonState();

    const calendarView = document.getElementById('scheduleCalendarView');
    const taskSummarySection = document.getElementById('taskSummarySection');
    if (calendarView) {
        calendarView.style.display = 'block';
    }
    if (taskSummarySection) {
        taskSummarySection.style.display = 'block';
    }
    
    displayScheduleStatistics();
    renderCalendar();
    renderTaskList();
}

/**
 * Initialize the schedule calendar for a plant
 * @param {number} plantId - The ID of the plant
 * @param {string} plantName - The name of the plant
 * @param {object} plantData - Plant data containing care instructions
 */
function openScheduleCalendar(plantId, plantName, plantData) {
    try {
        isViewOnlyMode = false; // Enable edit mode for new schedules
        isSavingSchedule = false;
        isLoadingSchedule = true;
        scheduleGenerationReady = false;
        currentPlantData = plantData;
        selectedDate = new Date();
        currentMonth = selectedDate.getMonth();
        currentYear = selectedDate.getFullYear();

        // Update modal header
        document.getElementById('modalPlantName').textContent = plantName;

        // Reset previous schedule state
        scheduleData = {};
        fullScheduleDataBackup = {};
        aiInsights = {};

        // Show loading state modal
        document.getElementById('scheduleCalendarModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        // Show Save Schedule button for edit mode
        const saveBtn = document.getElementById('saveScheduleBtn');
        if (saveBtn) {
            saveBtn.style.display = 'block';
            saveBtn.disabled = true;
            saveBtn.textContent = '💾 Save Schedule';
        }

        setScheduleGenerationStatus('Generating schedule...', { show: true, retry: false });
        updateSaveScheduleButtonState('Generating schedule...');

        const calendarView = document.getElementById('scheduleCalendarView');
        const taskSummarySection = document.getElementById('taskSummarySection');
        if (calendarView) {
            calendarView.style.display = 'none';
        }
        if (taskSummarySection) {
            taskSummarySection.style.display = 'none';
        }

        showLoadingState();
        fetchAISchedule(plantId, plantName, plantData?.planted_date || null);
    } catch (error) {
        console.error('Error opening schedule calendar:', error);
        if (typeof showNotification === 'function') {
            showNotification('⚠️ Error opening schedule builder: ' + error.message);
        } else {
            appAlert('⚠️ Error opening schedule builder: ' + error.message);
        }
    }
}

/**
 * Close the schedule calendar modal
 */
function closeScheduleCalendar(event) {
    // Only close if clicking on overlay, not content
    if (event && event.target.id !== 'scheduleCalendarModal') return;
    
    document.getElementById('scheduleCalendarModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
}

/**
 * Fetch AI-generated schedule from API
 */
function fetchAISchedule(plantId, plantName, plantedDate = null) {
    isLoadingSchedule = true;
    scheduleGenerationReady = false;
    updateSaveScheduleButtonState('Loading AI suggestions...');
    setScheduleGenerationStatus('Loading AI suggestions...', { show: true, retry: false });

    console.log('fetchAISchedule called with:', {
        plantId,
        plantName,
        plantedDate,
        currentPlantData,
        expected_harvest_date: currentPlantData?.expected_harvest_date
    });

    fetch(window.API_GENERATE_SCHEDULE, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.CSRF_TOKEN
        },
        body: JSON.stringify({
            plant_id: plantId,
            location: getUserLocation(),
            planted_date: plantedDate,
            expected_harvest_date: currentPlantData?.expected_harvest_date || null
        })
    })
    .then(response => {
        console.log('🔴 API RESPONSE RECEIVED - Status:', response.status, 'Size estimate:', response.headers.get('content-length'), 'bytes');
        
        // Check if response is OK before parsing JSON
        if (!response.ok) {
            console.error('API responded with status:', response.status, response.statusText);
            // Try to get error message from response, fallback to generic message
            return response.text().then(text => {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    return { success: false, error: `Server error (${response.status}): ${response.statusText}` };
                }
            });
        }
        return response.text().then(text => {
            console.log('🔴 RAW RESPONSE TEXT SIZE:', text.length, 'bytes');
            const data = JSON.parse(text);
            console.log('Raw JSON response parsed, data.data keys count:', Object.keys(data.data || {}).length);
            return data;
        });
    })
    .then(data => {
        if (data.success) {
            console.log('🔥 CRITICAL: Raw API Response Structure:', {
                response_keys: Object.keys(data),
                data_keys: Object.keys(data.data || {}),
                data_size: JSON.stringify(data).length,
                data_data_type: typeof data.data,
                is_array: Array.isArray(data.data),
                sample_keys: Object.keys(data.data || {}).slice(0, 20)
            });

            // Extract AI insights if available
            aiInsights = data.data._ai_insights || {};
            
            // CRITICAL: Create full copy BEFORE modifying
            const fullResponseData = JSON.parse(JSON.stringify(data.data));
            const fullResponseKeys = Object.keys(fullResponseData);
            console.log(' FULL RESPONSE - Keys count before processing:', fullResponseKeys.length);
            
            delete data.data._ai_insights;
            
            // CRITICAL: Log the EXACT data being stored
            const apiDateKeys = Object.keys(data.data);
            console.log('🔍 API RESPONSE ANALYSIS:', {
                totalDateKeysFromAPI: apiDateKeys.length,
                allDateKeys: apiDateKeys.sort(),
                firstDate: apiDateKeys.sort()[0],
                lastDate: apiDateKeys.sort()[apiDateKeys.length - 1],
                hasEmptyDates: apiDateKeys.some(k => !data.data[k] || data.data[k].length === 0),
                dateRangeByMonth: {
                    'May 2026': apiDateKeys.filter(d => d.startsWith('2026-05')).length,
                    'June 2026': apiDateKeys.filter(d => d.startsWith('2026-06')).length,
                    'July 2026': apiDateKeys.filter(d => d.startsWith('2026-07')).length,
                    'August 2026': apiDateKeys.filter(d => d.startsWith('2026-08')).length,
                    'September 2026': apiDateKeys.filter(d => d.startsWith('2026-09')).length,
                }
            });
            
            // Create a deep backup of the ENTIRE schedule BEFORE assigning to scheduleData
            fullScheduleDataBackup = JSON.parse(JSON.stringify(data.data));
            const backupKeys = Object.keys(fullScheduleDataBackup);
            console.log('🔐 BACKUP CREATED FIRST - Backup verification:', {
                backupDateCount: backupKeys.length,
                backupSize: JSON.stringify(fullScheduleDataBackup).length + ' bytes',
                firstBackupKey: backupKeys.sort()[0],
                lastBackupKey: backupKeys.sort()[backupKeys.length - 1],
                backup_months: backupKeys.map(d => d.substring(0, 7)).filter((v, i, a) => a.indexOf(v) === i).sort().length
            });
            
            // Now assign to scheduleData - use backup to ensure complete data
            scheduleData = JSON.parse(JSON.stringify(fullScheduleDataBackup));
            
            console.log(' SCHEDULE DATA ASSIGNED FROM BACKUP:', {
                scheduleDataDateCount: Object.keys(scheduleData).length,
                scheduleDataSize: JSON.stringify(scheduleData).length + ' bytes',
                matches_backup: Object.keys(scheduleData).length === backupKeys.length
            });
            
            // Get all date keys and find the date range
            const dateKeys = Object.keys(scheduleData).sort();
            const firstDate = dateKeys[0];
            const lastDate = dateKeys[dateKeys.length - 1];
            
            console.log('📅 Schedule data received:', {
                totalDateKeys: dateKeys.length,
                firstDate: firstDate,
                lastDate: lastDate,
                dateRange: `${firstDate} to ${lastDate}`,
                sampleDates: dateKeys.slice(0, 5).map(d => `${d} (${scheduleData[d]?.length || 0} tasks)`),
                all_months: dateKeys.map(d => d.substring(0, 7)).filter((v, i, a) => a.indexOf(v) === i).sort(),
                totalTasksCount: dateKeys.reduce((sum, date) => sum + (scheduleData[date]?.length || 0), 0)
            });
            
            displayScheduleStatistics();
            
            // IMPORTANT: Initialize calendar to FIRST date with tasks, not current month
            const allTaskDates = Object.keys(scheduleData).filter(k => k !== '_ai_insights').sort();
            if (allTaskDates.length > 0) {
                const firstTaskDate = new Date(allTaskDates[0] + 'T00:00:00');
                currentMonth = firstTaskDate.getMonth();
                currentYear = firstTaskDate.getFullYear();
                console.log('📅 Calendar initialized to first task date:', {
                    date: allTaskDates[0],
                    month: currentMonth,
                    year: currentYear
                });
            }
            
            renderCalendar();
            renderTaskList();
            renderAIInsights(); // Display harvest stage and other insights
            scheduleGenerationReady = getScheduleTaskCount(fullScheduleDataBackup) > 0;
            if (scheduleGenerationReady) {
                setScheduleGenerationStatus('', { show: false });
            } else {
                setScheduleGenerationStatus('No valid schedule tasks were generated. Please retry.', { show: true, retry: true });
            }
        } else {
            console.error('Schedule generation failed:', data.error);
            showNotification('⚠️ ' + (data.error || 'Failed to generate schedule'));
            // Use fallback schedule on error
            scheduleData = generateFallbackSchedule(currentPlantData);
            fullScheduleDataBackup = {};
            scheduleGenerationReady = false;
            setScheduleGenerationStatus(data.error || 'Failed to generate schedule. Please retry.', { show: true, retry: true });
            displayScheduleStatistics();
            renderCalendar();
            renderTaskList();
        }
        isLoadingSchedule = false;
        updateSaveScheduleButtonState();
    })
    .catch(error => {
        console.error('Error fetching schedule:', error);
        showNotification('⚠️ Error generating schedule. Using default schedule.');
        scheduleData = generateFallbackSchedule(currentPlantData);
        fullScheduleDataBackup = {};
        scheduleGenerationReady = false;
        setScheduleGenerationStatus('Error generating schedule. Please retry before saving.', { show: true, retry: true });
        displayScheduleStatistics();
        renderCalendar();
        renderTaskList();
        isLoadingSchedule = false;
        updateSaveScheduleButtonState();
    });
}

/**
 * Display schedule statistics (total days and tasks, plus current month stats)
 */
function getNormalizedScheduleSummary(data) {
    const keys = Object.keys(data)
        .filter(key => key !== '_ai_insights')
        .sort();

    let totalDays = 0;
    if (keys.length > 1) {
        const firstDate = new Date(keys[0] + 'T00:00:00');
        const lastDate = new Date(keys[keys.length - 1] + 'T00:00:00');
        totalDays = Math.round((lastDate - firstDate) / (1000 * 60 * 60 * 24));
    }

    let totalTasks = 0;
    keys.forEach(dateKey => {
        const tasks = data[dateKey];
        if (!Array.isArray(tasks)) return;

        const taskSignatures = {};
        tasks.forEach(task => {
            const taskName = task?.name || task?.task || 'Care task';
            const taskType = task?.type || task?.task_type || 'care';
            const signature = `${taskName}|${taskType}`;
            if (!taskSignatures[signature]) {
                taskSignatures[signature] = true;
                totalTasks += 1;
            }
        });
    });

    return { totalDays, totalTasks, keys };
}

function displayScheduleStatistics() {
    // DEBUG: Log the actual scheduleData state
    const allKeys = Object.keys(scheduleData);
    console.log('🔍 displayScheduleStatistics() called:', {
        scheduleData_keys_total: allKeys.length,
        scheduleData_all_keys: allKeys.sort(),
        fullScheduleDataBackup_keys: Object.keys(fullScheduleDataBackup).length,
        scheduleData_size_bytes: JSON.stringify(scheduleData).length,
        backup_size_bytes: JSON.stringify(fullScheduleDataBackup).length
    });
    
    // Use FULL BACKUP for the "Generated Schedule" total (not current view)
    const backupSummary = getNormalizedScheduleSummary(fullScheduleDataBackup);
    const totalDays = backupSummary.totalDays;
    const totalTasks = backupSummary.totalTasks;
    const backupKeys = backupSummary.keys;
    
    console.log('📊 Using BACKUP for Generated Schedule:', {
        total_days_from_backup: totalDays,
        total_tasks_from_backup: totalTasks,
        backup_date_range: backupKeys.length > 0 ? `${backupKeys[0]} to ${backupKeys[backupKeys.length - 1]}` : null
    });
    
    // Update the display
    document.getElementById('totalDays').textContent = totalDays;
    document.getElementById('totalTasks').textContent = totalTasks;
    const statsElement = document.getElementById('scheduleStats');
    if (statsElement) {
        statsElement.style.display = 'block';
    }
    
    console.log('📊 Schedule Statistics Updated:', {
        generatedSchedule_totalDays: totalDays,
        generatedSchedule_totalTasks: totalTasks
    });
}

/**
 * Render the calendar grid
 */
function renderCalendar() {
    // CRITICAL: Log scheduleData state at START of renderCalendar
    const scheduleDataKeys = Object.keys(scheduleData).filter(k => k !== '_ai_insights');
    console.log('📅 RENDER CALENDAR CALLED:', {
        scheduleData_total_dates: scheduleDataKeys.length,
        scheduleData_total_tasks: scheduleDataKeys.reduce((sum, d) => sum + (scheduleData[d]?.length || 0), 0),
        currentYear: currentYear,
        currentMonth: currentMonth,
        months_in_schedule: scheduleDataKeys.map(d => d.substring(0, 7)).filter((v, i, a) => a.indexOf(v) === i).sort()
    });
    
    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '';

    const firstDay = new Date(currentYear, currentMonth, 1);
    const lastDay = new Date(currentYear, currentMonth + 1, 0);
    const prevLastDay = new Date(currentYear, currentMonth, 0);
    const today = new Date();

    // Update month/year display
    const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                        'July', 'August', 'September', 'October', 'November', 'December'];
    document.getElementById('monthYearDisplay').textContent = 
        `${monthNames[currentMonth]} ${currentYear}`;

    // Get all schedule dates for analysis
    const scheduleDataKeysSorted = Object.keys(scheduleData).filter(k => k !== '_ai_insights').sort();
    const monthsInSchedule = scheduleDataKeysSorted.map(d => d.substring(0, 7)).filter((v, i, a) => a.indexOf(v) === i).sort();

    // Count tasks for this month and collect dates for logging
    let monthTaskCount = 0;
    let datesWithTasksInMonth = [];
    let datesWithoutTasksInMonth = [];
    
    for (let day = 1; day <= lastDay.getDate(); day++) {
        const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        if (scheduleData[dateStr] && Array.isArray(scheduleData[dateStr])) {
            monthTaskCount += scheduleData[dateStr].length;
            datesWithTasksInMonth.push(dateStr);
        } else {
            datesWithoutTasksInMonth.push(dateStr);
        }
    }
    
    console.log(`📅 Rendering calendar for ${monthNames[currentMonth]} ${currentYear}:`, {
        days_with_tasks_this_month: datesWithTasksInMonth.length,
        total_tasks_this_month: monthTaskCount,
        datesWithTasks_sample: datesWithTasksInMonth.slice(0, 10),
        all_months_in_schedule: monthsInSchedule,
        is_current_month_in_schedule: monthsInSchedule.includes(`${currentYear}-${String(currentMonth + 1).padStart(2, '0')}`),
        first_month_in_schedule: monthsInSchedule[0],
        last_month_in_schedule: monthsInSchedule[monthsInSchedule.length - 1]
    });

    // AUTO-NAVIGATE: If this month has no tasks but schedule has many, jump to first month with tasks
    if (datesWithTasksInMonth.length === 0 && scheduleDataKeys.length > 100) {
        console.log('⚠️ AUTO-NAVIGATE: Current month has 0 tasks but schedule has', scheduleDataKeys.length, 'dates. Jumping to first month with tasks:', monthsInSchedule[0]);
        
        const firstMonthWithTasks = monthsInSchedule[0];
        if (firstMonthWithTasks) {
            const [year, month] = firstMonthWithTasks.split('-');
            currentYear = parseInt(year);
            currentMonth = parseInt(month) - 1;
            console.log('Calendar jumped to:', monthNames[currentMonth], currentYear);
            
            // Recursively render again with correct month
            return renderCalendar();
        }
    }

    // Previous month's days (grayed out)
    for (let i = firstDay.getDay(); i > 0; i--) {
        const day = prevLastDay.getDate() - i + 1;
        createDayElement(grid, day, true, false);
    }

    // Current month's days
    for (let day = 1; day <= lastDay.getDate(); day++) {
        const isToday = day === today.getDate() && 
                       currentMonth === today.getMonth() && 
                       currentYear === today.getFullYear();
        
        // Create date string in YYYY-MM-DD format to check for tasks
        const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const hasTasks = scheduleData[dateStr] && Array.isArray(scheduleData[dateStr]) && scheduleData[dateStr].length > 0;
        
        createDayElement(grid, day, false, isToday, hasTasks, dateStr);
    }

    // Next month's days (grayed out)
    const remainingCells = 42 - grid.children.length; // 6 rows * 7 cols
    for (let day = 1; day <= remainingCells; day++) {
        createDayElement(grid, day, true, false);
    }
}

/**
 * Create a day element for the calendar
 */
function createDayElement(grid, day, isOtherMonth, isToday, hasTasks = false, dateKey = null) {
    const dayDiv = document.createElement('div');
    dayDiv.className = 'calendar-day';
    
    if (isOtherMonth) {
        dayDiv.classList.add('other-month');
    }
    if (isToday) {
        dayDiv.classList.add('today');
    }
    if (hasTasks) {
        dayDiv.classList.add('has-tasks');
    }

    const dayNumber = document.createElement('div');
    dayNumber.className = 'day-number';
    dayNumber.textContent = day;
    dayDiv.appendChild(dayNumber);

    if (hasTasks && dateKey && scheduleData[dateKey] && Array.isArray(scheduleData[dateKey]) && scheduleData[dateKey].length > 0) {
        // Add title with task names
        const taskNames = scheduleData[dateKey].map(t => t.name || t.icon).join(', ');
        dayDiv.title = taskNames;
        
        const indicator = document.createElement('div');
        indicator.className = 'day-tasks-indicator';
        
        // Get unique task types for this day and create color-coded dots from the legend palette.
        const taskTypes = [...new Set(scheduleData[dateKey].map(t => normalizeTaskType(t.type)))];
        
        indicator.innerHTML = taskTypes
            .map(type => `<span class="task-dot task-dot-${type}" style="--task-color: ${getTaskTypeColor(type)};"></span>`)
            .join('');
        
        dayDiv.appendChild(indicator);
    }

    if (!isOtherMonth && dateKey) {
        dayDiv.style.cursor = 'pointer';
        dayDiv.addEventListener('click', () => selectDate(dateKey));
    }

    grid.appendChild(dayDiv);
}

/**
 * Select a date and update task display
 */
function selectDate(dateStr) {
    // Remove previous selection
    document.querySelectorAll('.calendar-day.selected').forEach(el => {
        el.classList.remove('selected');
    });

    // Mark new selection
    const dayElements = document.querySelectorAll('.calendar-day:not(.other-month)');
    const dateObj = new Date(dateStr);
    let dayIndex = 0;
    
    for (let day = 1; day <= 31; day++) {
        const checkDateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        if (checkDateStr === dateStr && dayIndex < dayElements.length) {
            dayElements[dayIndex].classList.add('selected');
            break;
        }
        dayIndex++;
    }

    selectedDate = dateStr;
    renderTaskList();
}

/**
 * Render task list for selected date
 */
function renderTaskList() {
    const taskList = document.getElementById('taskList');
    
    console.log('renderTaskList called. selectedDate:', selectedDate, 'scheduleData keys:', Object.keys(scheduleData));
    
    if (!selectedDate) {
        console.log('No selectedDate, showing placeholder');
        taskList.innerHTML = '<p class="no-tasks">Select a date to view tasks</p>';
        return;
    }

    const tasks = scheduleData[selectedDate] || [];
    console.log(`Tasks for ${selectedDate}:`, tasks);

    if (tasks.length === 0) {
        taskList.innerHTML = '<p class="no-tasks">No tasks scheduled for this date</p>';
        return;
    }

    // Format the date for display
    const dateObj = new Date(selectedDate);
    const dateDisplay = dateObj.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

    taskList.innerHTML = `<div style="color: #666; font-size: 14px; margin-bottom: 15px;"><strong>${dateDisplay}</strong></div>` + 
        tasks.map((task, index) => {
            const taskType = normalizeTaskType(task.type);
            const taskColor = getTaskTypeColor(taskType);

            return `
        <div class="task-item ${taskType}${task.completed ? ' task-completed' : ''}" style="--task-color: ${taskColor};" data-date="${selectedDate}" data-task-index="${index}" data-task-type="${taskType}">
            <input
                type="checkbox"
                class="task-checkbox"
                data-date="${selectedDate}"
                data-task-index="${index}"
                ${task.completed ? 'checked' : ''}
                onchange="updateTaskCheckbox(this)"
            />
            <div class="task-icon">${task.icon}</div>
            <div class="task-content">
                <div class="task-name">${task.name}</div>
                ${task.description ? `<div class="task-frequency">${task.description}</div>` : ''}
            </div>
        </div>
    `;
        }).join('');

    updateScheduleProgressUI();
}

/**
 * Render AI insights including harvest stage
 */
function normalizeTaskDateKey(key) {
    const rawKey = String(key || '').trim();

    if (/^\d{4}-\d{2}-\d{2}$/.test(rawKey)) {
        return rawKey;
    }

    const harvestMatch = rawKey.match(/^harvest_(\d{4}-\d{2}-\d{2})$/i);
    if (harvestMatch) {
        return harvestMatch[1];
    }

    const taskMatch = rawKey.match(/^task_(\d{4}-\d{2}-\d{2})$/i);
    if (taskMatch) {
        return taskMatch[1];
    }

    const dayMatch = rawKey.match(/^day[_\s-]?(\d+)$/i);
    if (dayMatch && currentPlantData?.planted_date) {
        const dayNumber = Math.max(parseInt(dayMatch[1], 10), 1);
        const [year, month, day] = currentPlantData.planted_date.split('-').map(Number);
        const plantedDate = new Date(year, month - 1, day); // Local timezone date
        // Use local date arithmetic
        plantedDate.setDate(plantedDate.getDate() + dayNumber - 1);
        return formatDate(plantedDate);
    }

    const numericMatch = rawKey.match(/^(\d+)$/);
    if (numericMatch && currentPlantData?.planted_date) {
        const dayNumber = Math.max(parseInt(numericMatch[1], 10), 1);
        const [year, month, day] = currentPlantData.planted_date.split('-').map(Number);
        const plantedDate = new Date(year, month - 1, day); // Local timezone date
        // Use local date arithmetic
        plantedDate.setDate(plantedDate.getDate() + dayNumber - 1);
        return formatDate(plantedDate);
    }

    const weekMatch = rawKey.match(/^week[_\s-]?(\d+)$/i);
    if (weekMatch && currentPlantData?.planted_date) {
        const weekNumber = Math.max(parseInt(weekMatch[1], 10), 1);
        const [year, month, day] = currentPlantData.planted_date.split('-').map(Number);
        const plantedDate = new Date(year, month - 1, day); // Local timezone date
        // Use local date arithmetic
        plantedDate.setDate(plantedDate.getDate() + (weekNumber - 1) * 7);
        return formatDate(plantedDate);
    }

    const parsed = new Date(rawKey);
    if (!isNaN(parsed)) {
        return parsed.toISOString().slice(0, 10);
    }

    return null;
}

function renderAIInsights() {
    const insightsContainer = document.getElementById('aiInsightsContainer');
    if (!insightsContainer) return;
    
    if (!aiInsights || Object.keys(aiInsights).length === 0) {
        insightsContainer.style.display = 'none';
        return;
    }
    
    // Display month overview
    const monthOverviewEl = document.getElementById('monthOverview');
    if (monthOverviewEl && aiInsights.month_overview) {
        monthOverviewEl.textContent = aiInsights.month_overview;
    }
    
    // Display climate notes
    const climateNotesEl = document.getElementById('climateNotes');
    if (climateNotesEl && aiInsights.climate_notes) {
        climateNotesEl.textContent = aiInsights.climate_notes;
    }
    
    // Display expected harvest date if available
    if (aiInsights.expected_harvest_date) {
        const harvestDateEl = document.getElementById('expectedHarvestDate');
        if (harvestDateEl) {
            const harvestDate = new Date(aiInsights.expected_harvest_date);
            const formattedDate = harvestDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
            harvestDateEl.innerHTML = `<strong>📅 Expected Harvest Date:</strong> ${formattedDate}`;
            harvestDateEl.style.display = 'block';
        }
    }
    
    // Display harvest stage with badge
    const harvestStageEl = document.getElementById('harvestStageDisplay');
    if (!harvestStageEl) return;
    const harvestStage = aiInsights.harvest_stage || 'growing';
    
    const stageConfig = {
        'seedling': { emoji: '🌱', label: 'Seedling Stage', color: '#4CAF50' },
        'growing': { emoji: '🌿', label: 'Growing Stage', color: '#2196F3' },
        'maturing': { emoji: '🌾', label: 'Maturing - Reduce fertilization', color: '#FF9800' },
        'ready_to_harvest': { emoji: '', label: 'Ready to Harvest!', color: '#F44336' },
        'harvesting_complete': { emoji: '✨', label: 'Harvest Complete - Plant cycle ended', color: '#9C27B0' }
    };
    
    const stage = stageConfig[harvestStage] || stageConfig['growing'];
    harvestStageEl.innerHTML = `
        <div style="display: flex; align-items: center; gap: 12px; padding: 10px 15px; background: ${stage.color}20; border-left: 4px solid ${stage.color}; border-radius: 4px;">
            <span style="font-size: 24px;">${stage.emoji}</span>
            <strong style="color: ${stage.color};">${stage.label}</strong>
        </div>
    `;
    
    // Show insights container if we have any insights
    if (aiInsights.month_overview || aiInsights.climate_notes || aiInsights.harvest_stage) {
        insightsContainer.style.display = 'block';
    }
}

/**
 * Navigate to previous month
 */
function previousMonth() {
    const scheduleDataKeysBefore = Object.keys(scheduleData).length;
    
    if (currentMonth === 0) {
        currentMonth = 11;
        currentYear--;
    } else {
        currentMonth--;
    }
    
    const scheduleDataKeysAfter = Object.keys(scheduleData).length;
    console.log('⬅️ Navigation: Previous Month', {
        keys_before: scheduleDataKeysBefore,
        keys_after: scheduleDataKeysAfter,
        data_lost: scheduleDataKeysBefore !== scheduleDataKeysAfter,
        backup_keys: Object.keys(fullScheduleDataBackup).length
    });
    
    displayScheduleStatistics();
    renderCalendar();
    renderTaskList();
}

/**
 * Navigate to next month
 */
function nextMonth() {
    const scheduleDataKeysBefore = Object.keys(scheduleData).length;
    
    if (currentMonth === 11) {
        currentMonth = 0;
        currentYear++;
    } else {
        currentMonth++;
    }
    
    const scheduleDataKeysAfter = Object.keys(scheduleData).length;
    console.log('➡️ Navigation: Next Month', {
        keys_before: scheduleDataKeysBefore,
        keys_after: scheduleDataKeysAfter,
        data_lost: scheduleDataKeysBefore !== scheduleDataKeysAfter,
        backup_keys: Object.keys(fullScheduleDataBackup).length
    });
    
    displayScheduleStatistics();
    renderCalendar();
    renderTaskList();
}

/**
 * Regenerate the AI schedule for the current plant
 */
function regenerateScheduleForCurrentPlant() {
    if (!currentPlantData) {
        showNotification('⚠️ No plant data available');
        return;
    }
    
    console.log('🔁 Regenerating schedule for plant:', currentPlantData.plant_name);
    // Reset scheduleData to ensure clean slate before new generation
    scheduleData = {};
    fullScheduleDataBackup = {};
    scheduleGenerationReady = false;
    isLoadingSchedule = true;
    setScheduleGenerationStatus('Loading AI suggestions...', { show: true, retry: false });
    updateSaveScheduleButtonState('Loading AI suggestions...');
    showLoadingState();
    fetchAISchedule(currentPlantData.id, currentPlantData.plant_name, currentPlantData.planted_date);
}

/**
 * Save schedule preferences
 */
function saveSchedulePreferences(event) {
    event?.preventDefault?.();

    console.log('💾 SAVE TRIGGERED - Initial state check:', {
        currentPlantData: !!currentPlantData,
        scheduleData_keys: Object.keys(scheduleData || {}).length,
        backup_keys: Object.keys(fullScheduleDataBackup || {}).length
    });

    if (isLoadingSchedule || isSavingSchedule || !scheduleGenerationReady || !hasValidGeneratedSchedule()) {
        console.warn('Save blocked until generated schedule data is ready.', {
            isLoadingSchedule,
            isSavingSchedule,
            scheduleGenerationReady,
            taskCount: getScheduleTaskCount(fullScheduleDataBackup)
        });
        showNotification(isLoadingSchedule ? 'Schedule is still generating. Please wait.' : 'Generate a valid schedule before saving.');
        updateSaveScheduleButtonState(isLoadingSchedule ? 'Generating schedule...' : 'Save Schedule');
        return;
    }

    // CRITICAL: Show a popup with exact counts before saving
    const currentKeys = Object.keys(scheduleData || {});
    const backupKeys = Object.keys(fullScheduleDataBackup || {});
    const dataLoss = backupKeys.length - currentKeys.length;
    
    console.warn(`🚨 CRITICAL DATA CHECK:
    - Current scheduleData keys: ${currentKeys.length}
    - Backup keys: ${backupKeys.length}
    - Data loss detected: ${dataLoss > 0 ? `YES (${dataLoss} dates lost)` : 'NO'}
    - Backup matches current: ${currentKeys.length === backupKeys.length ? 'YES' : 'NO'}
    `);

    if (!currentPlantData || !scheduleData || Object.keys(scheduleData).length === 0) {
        console.error('❌ SAVE FAILED: Missing data', {
            currentPlantData: !!currentPlantData,
            scheduleData: !!scheduleData,
            scheduleData_keys: Object.keys(scheduleData || {}).length
        });
        showNotification('⚠️ No schedule to save');
        return;
    }

    // Show saving state
    const saveBtn = event?.target || document.getElementById('saveScheduleBtn');
    const originalText = saveBtn ? saveBtn.textContent : 'Save Schedule';
    isSavingSchedule = true;
    if (saveBtn) {
        saveBtn.textContent = 'Saving...';
        saveBtn.disabled = true;
    }

    // CRITICAL: Check if scheduleData was corrupted and restore from backup if necessary
    const currentScheduleKeys = Object.keys(scheduleData);
    const backupScheduleKeys = Object.keys(fullScheduleDataBackup);
    
    console.log('🚨 SAVE DATA VALIDATION:', {
        currentScheduleDataKeys: currentScheduleKeys.length,
        backupScheduleDataKeys: backupScheduleKeys.length,
        dataWasLost: currentScheduleKeys.length < backupScheduleKeys.length,
        currentKeys_sample: currentScheduleKeys.slice(0, 5),
        backupKeys_sample: backupScheduleKeys.slice(0, 5)
    });

    // If data was lost (currentScheduleKeys < backupScheduleKeys), restore from backup
    let dataToSave = scheduleData;
    if (currentScheduleKeys.length < backupScheduleKeys.length) {
        console.warn('⚠️ DETECTED DATA LOSS! Restoring from backup...');
        console.warn(`Current: ${currentScheduleKeys.length} keys, Backup: ${backupScheduleKeys.length} keys`);
        dataToSave = fullScheduleDataBackup;
        scheduleData = JSON.parse(JSON.stringify(fullScheduleDataBackup)); // Also restore to live variable
    }

    // Log the final data to save
    console.log('📊 FINAL DATA TO SAVE:', {
        totalKeys: Object.keys(dataToSave).length,
        allKeys: Object.keys(dataToSave).sort(),
        firstKey: Object.keys(dataToSave).sort()[0],
        lastKey: Object.keys(dataToSave).sort()[Object.keys(dataToSave).length - 1]
    });

    // Log current scheduleData state BEFORE processing
    const allScheduleKeys = Object.keys(dataToSave);
    console.log('📊 Schedule data before processing:', {
        totalKeys: allScheduleKeys.length,
        hasAiInsights: '_ai_insights' in dataToSave,
        allKeys: allScheduleKeys
    });

    // Remove AI insights from schedule data before saving and normalize date keys
    const scheduleToSave = {};
    let aiInsightsToSave = {};
    const rawDateKeyMapping = [];
    const invalidKeys = [];

    Object.keys(dataToSave).forEach(key => {
        if (key === '_ai_insights') {
            aiInsightsToSave = dataToSave[key];
            return;
        }

        const normalizedKey = normalizeTaskDateKey(key);
        if (!normalizedKey) {
            invalidKeys.push(key);
            console.warn(`❌ Invalid key that could not be normalized: "${key}"`);
            return;
        }

        rawDateKeyMapping.push({ raw: key, normalized: normalizedKey });

        if (!scheduleToSave[normalizedKey]) {
            scheduleToSave[normalizedKey] = [];
        }
        scheduleToSave[normalizedKey] = scheduleToSave[normalizedKey].concat(dataToSave[key]);
    });

    const taskDateKeys = Object.keys(scheduleToSave).sort();

    if (invalidKeys.length > 0) {
        console.warn('⚠️ Some schedule date keys could not be normalized and will not be saved:', invalidKeys);
    }

    let totalTasksToSave = 0;
    taskDateKeys.forEach(key => {
        if (Array.isArray(scheduleToSave[key])) {
            totalTasksToSave += scheduleToSave[key].length;
        }
    });

    console.log('Saving schedule to API', {
        plantId: currentPlantData.id,
        plantName: currentPlantData.plant_name,
        plantedDate: currentPlantData.planted_date,
        expectedHarvestDate: aiInsightsToSave.expected_harvest_date || currentPlantData.expected_harvest_date,
        totalDates: taskDateKeys.length,
        totalTasks: totalTasksToSave,
        rawDateKeyMapping,
        sampleDates: taskDateKeys.slice(0, 5).map(d => `${d} (${scheduleToSave[d]?.length || 0} tasks)`),
        allDateKeys: taskDateKeys
    });

    // Prepare the payload
    const payload = {
        plant_id: currentPlantData.id,
        plant_name: currentPlantData.plant_name,
        planted_date: currentPlantData.planted_date,
        expected_harvest_date: aiInsightsToSave.expected_harvest_date || currentPlantData.expected_harvest_date,
        schedule_data: scheduleToSave,
        ai_insights: aiInsightsToSave,
        raw_key_mapping: rawDateKeyMapping,
    };

    const payloadSize = JSON.stringify(payload).length;
    console.log('📤 SENDING PAYLOAD:', {
        payload_size: payloadSize + ' bytes (' + (payloadSize / 1024).toFixed(2) + ' KB)',
        endpoint: window.API_SAVE_SCHEDULE || '/api/schedule/save',
        method: 'POST',
        date_count: taskDateKeys.length,
        task_count: totalTasksToSave
    });

    // Send to API
    fetch(window.API_SAVE_SCHEDULE || '/api/schedule/save', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.CSRF_TOKEN
        },
        body: JSON.stringify(payload)
    })
    .then(response => {
        console.log('📥 SAVE RESPONSE - Status:', response.status);
        if (!response.ok) {
            console.error('❌ HTTP Error Response:', response.status, response.statusText);
            return response.text().then(text => {
                console.error('Response body:', text);
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            });
        }
        return response.json();
    })
    .then(data => {
        console.log('📥 SAVE RESPONSE - Data received:', data);
        if (data.success) {
            console.log(' SAVE SUCCESSFUL!');
            showNotification(' Schedule saved successfully! Redirecting to My Saved Schedules...');
            try {
                // Mark the plant card in the current page as already scheduled so user doesn't need to reload
                if (currentPlantData && currentPlantData.id) {
                    markPlantAsScheduled(currentPlantData.id);
                    // Let other scripts know a schedule was saved
                    try { window.dispatchEvent(new CustomEvent('scheduleSaved', { detail: { plantId: currentPlantData.id } })); } catch(e) { /* ignore */ }
                }
            } catch (err) {
                console.warn('Error marking plant as scheduled:', err);
            }

            const redirectUrl = window.MY_SAVED_SCHEDULE_DETAIL_URL || `/my-saved-schedule/${data.saved_schedule_id}`;
            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 1000);
        } else {
            console.error('❌ SAVE FAILED - Server error:', data.error);
            showNotification('⚠️ ' + (data.error || 'Failed to save schedule'));
            isSavingSchedule = false;
            updateSaveScheduleButtonState(originalText || 'Save Schedule');
        }
    })
    .catch(error => {
        console.error('❌ SAVE FAILED - Network/Fetch error:', error);
        console.error('Error details:', {
            message: error.message,
            stack: error.stack
        });
        showNotification('⚠️ Error saving schedule: ' + error.message);
        isSavingSchedule = false;
        updateSaveScheduleButtonState(originalText || 'Save Schedule');
    });
}

/**
 * Handle task checkbox update in calendar
 */
function updateTaskCheckbox(checkbox) {
    const dateKey = checkbox.dataset.date;
    const taskIndex = Number(checkbox.dataset.taskIndex);
    const task = scheduleData?.[dateKey]?.[taskIndex];

    if (!task) {
        console.warn('Unable to find task for checkbox update:', dateKey, taskIndex);
        return;
    }

    const originalCompleted = task.completed;
    const newCompleted = checkbox.checked;

    task.completed = newCompleted;
    checkbox.parentElement.classList.toggle('task-completed', newCompleted);
    updateScheduleProgressUI();

    if (task.id) {
        persistTaskCompletion(task.id, newCompleted).catch(() => {
            task.completed = originalCompleted;
            checkbox.checked = originalCompleted;
            checkbox.parentElement.classList.toggle('task-completed', originalCompleted);
            updateScheduleProgressUI();
        });
    }
}

function updateScheduleProgressUI() {
    const allTasks = Object.values(scheduleData).flat();
    const totalTasks = allTasks.length;
    const completedTasks = allTasks.filter(task => task.completed).length;
    const remainingTasks = totalTasks - completedTasks;
    const percent = totalTasks ? Math.round((completedTasks / totalTasks) * 100) : 0;

    const progressMeta = document.getElementById('scheduleProgressMeta');
    const progressFill = document.getElementById('scheduleProgressFill');
    const progressPercent = document.getElementById('scheduleProgressPercent');
    const completedCount = document.getElementById('scheduleCompletedCount');
    const remainingCount = document.getElementById('scheduleRemainingCount');

    if (progressMeta) {
        progressMeta.textContent = `${completedTasks} of ${totalTasks} tasks completed`;
    }
    if (progressFill) {
        progressFill.style.width = `${percent}%`;
    }
    if (progressPercent) {
        progressPercent.textContent = `${percent}%`;
    }
    if (completedCount) {
        completedCount.textContent = completedTasks;
    }
    if (remainingCount) {
        remainingCount.textContent = remainingTasks;
    }
}

function updateTaskCompletion(taskId, isCompleted) {
    const checkbox = document.getElementById(`task-${taskId}`);
    if (!checkbox) {
        console.warn('Task checkbox not found for task id', taskId);
        return;
    }

    console.debug('updateTaskCompletion called', { taskId, isCompleted });

    const taskItem = checkbox.closest('.task-item');
    const originalState = checkbox.checked;

    if (taskItem) {
        taskItem.classList.toggle('task-completed', isCompleted);
        const taskName = taskItem.querySelector('.task-name');
        if (taskName) {
            taskName.style.textDecoration = isCompleted ? 'line-through' : 'none';
            taskName.style.opacity = isCompleted ? '0.6' : '1';
        }

        const statusBadge = taskItem.querySelector('.task-status.completed');
        if (isCompleted) {
            if (!statusBadge) {
                const badge = document.createElement('div');
                badge.className = 'task-status completed';
                badge.textContent = '✓';
                taskItem.appendChild(badge);
            }
        } else if (statusBadge) {
            statusBadge.remove();
        }
    }

    // Optimistic update and disable input while request is in-flight
    checkbox.checked = isCompleted;
    checkbox.disabled = true;
    updateScheduleDetailProgressUI();

    persistTaskCompletion(taskId, isCompleted).then((data) => {
        console.debug('persistTaskCompletion success', data);
        checkbox.disabled = false;
    }).catch(() => {
        if (taskItem) {
            taskItem.classList.toggle('task-completed', originalState);
            const taskName = taskItem.querySelector('.task-name');
            if (taskName) {
                taskName.style.textDecoration = originalState ? 'line-through' : 'none';
                taskName.style.opacity = originalState ? '0.6' : '1';
            }

            const statusBadge = taskItem.querySelector('.task-status.completed');
            if (originalState) {
                if (!statusBadge) {
                    const badge = document.createElement('div');
                    badge.className = 'task-status completed';
                    badge.textContent = '✓';
                    taskItem.appendChild(badge);
                }
            } else if (statusBadge) {
                statusBadge.remove();
            }
        }
        checkbox.checked = originalState;
        checkbox.disabled = false;
        updateScheduleDetailProgressUI();
    });
}

function persistTaskCompletion(taskId, isCompleted) {
    const csrfToken = window.CSRF_TOKEN || document.querySelector('meta[name="csrf-token"]')?.content;
    const base = window.API_BASE || '/api';
    const taskIdNumber = Number(taskId);

    if (Number.isNaN(taskIdNumber)) {
        return Promise.reject(new Error('Invalid task id')); 
    }

    const url = `${base}/schedule/task/${taskIdNumber}`;

    console.debug('Persisting task completion', { url, taskId: taskIdNumber, isCompleted, csrfToken });

    return fetch(url, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest'
        },
        credentials: 'same-origin',
        body: JSON.stringify({ is_completed: Boolean(isCompleted) })
    })
    .then(async response => {
        // Try to parse JSON; if that fails, capture text for debugging
        let data = {};
        try {
            data = await response.json();
        } catch (e) {
            const txt = await response.text().catch(() => '');
            console.error('Non-JSON response from task update:', response.status, txt);
            throw new Error(`Server returned non-JSON response (${response.status})`);
        }

        if (!response.ok || !data.success) {
            const msg = data.error || data.message || `Failed to update task (${response.status})`;
            console.error('Task update failed response:', response.status, data);
            throw new Error(msg);
        }

        return data;
    })
    .catch(error => {
        console.error('Task completion persist failed:', error);
        showNotification(`⚠️ ${error.message}`);
        throw error;
    });
}

function updateScheduleDetailProgressUI() {
    const checkboxes = Array.from(document.querySelectorAll('.task-check'));
    if (!checkboxes.length) return;

    const totalTasks = checkboxes.length;
    const completedTasks = checkboxes.filter(input => input.checked).length;
    const remainingTasks = totalTasks - completedTasks;
    const percent = totalTasks ? Math.round((completedTasks / totalTasks) * 100) : 0;

    const progressMeta = document.getElementById('scheduleProgressMeta');
    const progressFill = document.getElementById('scheduleProgressFill');
    const progressPercent = document.getElementById('scheduleProgressPercent');
    const completedCount = document.getElementById('scheduleCompletedCount');
    const remainingCount = document.getElementById('scheduleRemainingCount');

    if (progressMeta) {
        progressMeta.textContent = `${completedTasks} of ${totalTasks} tasks completed`;
    }
    if (progressFill) {
        progressFill.style.width = `${percent}%`;
    }
    if (progressPercent) {
        progressPercent.textContent = `${percent}%`;
    }
    if (completedCount) {
        completedCount.textContent = completedTasks;
    }
    if (remainingCount) {
        remainingCount.textContent = remainingTasks;
    }
}

function collectCheckedTaskUpdates() {
    return Array.from(document.querySelectorAll('.task-check')).map((input) => ({
        task_id: Number(input.id.replace('task-', '')),
        is_completed: input.checked,
    }));
}

function bulkPersistTaskCompletion(taskUpdates, {keepalive = false} = {}) {
    const csrfToken = window.CSRF_TOKEN || document.querySelector('meta[name="csrf-token"]')?.content;
    const base = window.API_BASE || '/api';
    const url = `${base}/schedule/tasks/bulk-update`;

    console.debug('Bulk persisting task completion', { url, taskUpdates, csrfToken, keepalive });

    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ task_updates: taskUpdates }),
        keepalive,
    })
    .then(async response => {
        let data = {};
        try {
            data = await response.json();
        } catch (e) {
            const txt = await response.text().catch(() => '');
            console.error('Non-JSON response from bulk task update:', response.status, txt);
            throw new Error(`Server returned non-JSON response (${response.status})`);
        }

        if (!response.ok || !data.success) {
            const msg = data.error || data.message || `Failed to bulk update tasks (${response.status})`;
            console.error('Bulk task update failed response:', response.status, data);
            throw new Error(msg);
        }

        return data;
    });
}

window.addEventListener('beforeunload', () => {
    const taskUpdates = collectCheckedTaskUpdates();
    if (!taskUpdates.length) {
        return;
    }

    bulkPersistTaskCompletion(taskUpdates, { keepalive: true }).catch((error) => {
        console.warn('Failed to persist checked tasks on unload:', error);
    });
});

/**
 * Show loading state in calendar
 */
function showLoadingState() {
    const grid = document.getElementById('calendarGrid');
    grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #999;">🤖 AI is generating your personalized schedule...</div>';
    document.getElementById('taskList').innerHTML = '<p class="no-tasks">Loading AI-powered schedule...</p>';
}

/**
 * Get user's location from their profile or use default
 */
function getUserLocation() {
    // Try to get from user data if available
    if (window.userLocation) return window.userLocation;
    // Default to Philippines for VeggieAI
    return 'Philippines';
}

/**
 * Helper function to check schedule data integrity (call from browser console)
 */
window.debugScheduleData = function() {
    const current = Object.keys(scheduleData).length;
    const backup = Object.keys(fullScheduleDataBackup).length;
    
    console.group('🔍 SCHEDULE DATA DEBUG');
    console.log('Current scheduleData keys:', current);
    console.log('Backup scheduleData keys:', backup);
    console.log('Data integrity:', current === backup ? ' INTACT' : '⚠️ CORRUPTED');
    console.log('Current scheduleData:', scheduleData);
    console.log('Backup scheduleData:', fullScheduleDataBackup);
    
    if (current < backup) {
        console.error('❌ DATA LOSS DETECTED!');
        console.error(`Lost ${backup - current} dates!`);
        console.log('Available keys in backup:', Object.keys(fullScheduleDataBackup).sort());
        console.log('Available keys in current:', Object.keys(scheduleData).sort());
    }
    console.groupEnd();
};

/**
 * Helper to restore data from backup (call from browser console)
 */
window.restoreScheduleFromBackup = function() {
    console.warn('🔧 MANUALLY RESTORING SCHEDULE FROM BACKUP...');
    scheduleData = JSON.parse(JSON.stringify(fullScheduleDataBackup));
    console.log(' Schedule restored! Keys:', Object.keys(scheduleData).length);
    renderCalendar();
    renderTaskList();
};


/**
 * Generate fallback schedule using rule-based approach
 */
function generateFallbackSchedule(plantData) {
    const schedule = {};
    
    // Helper function to format date as YYYY-MM-DD
    const formatDate = (date) => {
        // Use local date methods to format the date (not UTC)
        // This matches what the backend expects
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    };

    // Helper function to parse ISO date string as LOCAL date, not UTC
    const parseLocalDate = (dateStr) => {
        // Split the date string and create a date in local timezone
        const [year, month, day] = dateStr.split('-').map(Number);
        return new Date(year, month - 1, day); // This creates the date in local timezone
    };

    // Determine schedule duration
    let startDate = new Date();
    let endDate = new Date();
    let scheduleDays = 30; // Default fallback

    // If we have planted_date and expected_harvest_date, calculate the duration
    if (plantData?.planted_date && plantData?.expected_harvest_date) {
        try {
            startDate = parseLocalDate(plantData.planted_date);
            endDate = parseLocalDate(plantData.expected_harvest_date);
            scheduleDays = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24)) + 1;
            scheduleDays = Math.min(scheduleDays, 180); // Cap at 180 days
            console.log('Fallback schedule using date range:', {
                startDate: plantData.planted_date,
                endDate: plantData.expected_harvest_date,
                scheduleDays: scheduleDays,
                startDateObj: startDate,
                endDateObj: endDate
            });
        } catch (e) {
            console.warn('Could not parse dates for fallback schedule:', e);
        }
    }

    // Helper function to add days using local date arithmetic
    const addDaysLocal = (date, days) => {
        const result = new Date(date);
        result.setDate(result.getDate() + days);
        return result;
    };

    // Add an initial planting/sowing task for start date
    const startStr = formatDate(startDate);
    schedule[startStr] = schedule[startStr] || [];
    schedule[startStr].push({
        type: 'planting',
        name: 'Sow seeds',
        icon: '🌱',
        frequency: 'Once',
        description: 'Sow seeds at recommended depth. Keep soil moist during germination.',
        time: 'morning',
    });

    // Watering every 2-3 days
    for (let day = 2; day <= scheduleDays; day += 3) {
        const taskDate = addDaysLocal(startDate, day);
        const dateStr = formatDate(taskDate);
        
        if (!schedule[dateStr]) schedule[dateStr] = [];
        schedule[dateStr].push({
            type: 'watering',
            name: 'Water plant',
            icon: '💧',
            frequency: 'Every 2-3 days',
            description: 'Water thoroughly until soil is moist. Check soil moisture before watering.',
            time: 'morning',
        });
    }

    // Fertilization every 2-3 weeks
    for (let day = 7; day <= scheduleDays; day += 14) {
        const taskDate = addDaysLocal(startDate, day);
        const dateStr = formatDate(taskDate);
        
        if (!schedule[dateStr]) schedule[dateStr] = [];
        schedule[dateStr].push({
            type: 'fertilization',
            name: 'Apply fertilizer',
            icon: '🧪',
            frequency: 'Every 2-3 weeks',
            description: 'Apply balanced fertilizer according to package instructions.',
            time: 'morning',
        });
    }

    // Pruning at different intervals
    let pruneDate = addDaysLocal(startDate, 10);
    let pruneDateStr = formatDate(pruneDate);
    if (!schedule[pruneDateStr]) schedule[pruneDateStr] = [];
    schedule[pruneDateStr].push({
        type: 'pruning',
        name: 'Prune plant',
        icon: '✂️',
        frequency: 'As needed',
        description: 'Remove dead leaves and promote bushier growth.',
        time: 'morning',
    });

    pruneDate = addDaysLocal(startDate, Math.min(25, scheduleDays - 5));
    pruneDateStr = formatDate(pruneDate);
    if (!schedule[pruneDateStr]) schedule[pruneDateStr] = [];
    schedule[pruneDateStr].push({
        type: 'pruning',
        name: 'Shape and maintain',
        icon: '✂️',
        frequency: 'As needed',
        description: 'Check growth and shape the plant as needed.',
        time: 'morning',
    });

    // Weekly inspection throughout the schedule
    for (let day = 1; day <= scheduleDays; day += 7) {
        const taskDate = addDaysLocal(startDate, day);
        const dateStr = formatDate(taskDate);
        
        if (!schedule[dateStr]) schedule[dateStr] = [];
        schedule[dateStr].push({
            type: 'care',
            name: 'Plant inspection',
            icon: '🔍',
            frequency: 'Weekly',
            description: 'Inspect for pests, diseases, and overall health.',
            time: 'morning',
        });
    }

    // Harvesting - around 75-85% through the schedule
    const harvestStartDay = Math.floor(scheduleDays * 0.75);
    const harvestEndDay = Math.floor(scheduleDays * 0.85);
    
    for (let day = harvestStartDay; day <= harvestEndDay; day += 3) {
        const taskDate = addDaysLocal(startDate, day);
        const dateStr = formatDate(taskDate);
        
        if (!schedule[dateStr]) schedule[dateStr] = [];
        schedule[dateStr].push({
            type: 'harvesting',
            name: 'Harvest plant',
            icon: '🌾',
            frequency: 'As plant matures',
            description: 'Check if plant is ready for harvest. Harvest when mature and ripe.',
            time: 'morning',
        });
    }

    return schedule;
}

/**
 * Show notification toast
 */
function showNotification(message) {
    const toast = document.getElementById('toast');
    if (toast) {
        document.getElementById('toastMsg').textContent = message;
        toast.classList.add('show');
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }
}

/**
 * Mark a plant card as scheduled on the current page without reload.
 * Looks for the form with `data-plant-id` inside `.plant-card` and replaces
 * the schedule button with a disabled 'Already Scheduled' button.
 */
function markPlantAsScheduled(plantId) {
    if (!plantId) return;
    try {
        const selector = `.plant-card form[data-plant-id="${plantId}"]`;
        const form = document.querySelector(selector);
        if (!form) return;

        const actions = form.parentElement; // .plant-card-actions
        if (!actions) return;

        // Replace or add the already-scheduled button
        const scheduleBtn = actions.querySelector('.schedule-btn');
        const scheduledBtnHtml = '<button type="button" class="schedule-btn" style="opacity: 0.6; cursor: default;" disabled>✓ Already Scheduled</button>';

        if (scheduleBtn) {
            scheduleBtn.outerHTML = scheduledBtnHtml;
        } else {
            // insert at the start of actions
            actions.insertAdjacentHTML('afterbegin', scheduledBtnHtml);
        }

        // Optionally remove the remove form's onclick to avoid accidental reopen
        form.querySelectorAll('button').forEach(btn => btn.setAttribute('disabled', 'disabled'));
    } catch (e) {
        console.warn('markPlantAsScheduled error', e);
    }
}
