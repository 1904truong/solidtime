import { useLocalStorage } from '@vueuse/core';

// Language of the daily tasks page only, the rest of the app is English
const messages = {
    title: ['Daily Tasks', 'Việc trong ngày'],
    view: ['View', 'Kiểu xem'],
    day: ['Day', 'Ngày'],
    week: ['Week', 'Tuần'],
    myLists: ['My lists', 'Danh sách của tôi'],
    today: ['Today', 'Hôm nay'],
    date: ['Date', 'Chọn ngày'],
    carryOver: ['Move unfinished to today', 'Chuyển việc chưa xong sang hôm nay'],
    autoCarryOver: ['Automatically every day', 'Tự động mỗi ngày'],
    import: ['Import WeekToDo', 'Nhập từ WeekToDo'],
    backupFile: ['WeekToDo backup file', 'File sao lưu WeekToDo'],
    imported: ['Imported', 'Đã nhập'],
    skipped: ['already there', 'đã có sẵn'],
    unsupportedRepeats: ['Repeat rules not supported', 'Kiểu lặp chưa hỗ trợ'],
    newListName: ['New list name', 'Tên danh sách mới'],
    addList: ['Add list', 'Thêm danh sách'],
    listName: ['List name', 'Tên danh sách'],
    deleteList: ['Delete list', 'Xoá danh sách'],
    confirmDeleteList: [
        'Delete this list and all its tasks?',
        'Xoá danh sách này và mọi việc trong đó?',
    ],
    loading: ['Loading…', 'Đang tải…'],
    newTask: ['New task', 'Việc mới'],
    addTask: ['Add task', 'Thêm việc'],
    done: ['Done', 'Xong'],
    taskTitle: ['Task title', 'Tên việc'],
    startTimer: ['Start timer', 'Bấm giờ'],
    details: ['Details', 'Chi tiết'],
    notes: ['Notes', 'Ghi chú'],
    notesPlaceholder: ['Notes (Markdown)', 'Ghi chú (Markdown)'],
    time: ['Time', 'Giờ hẹn'],
    remind: ['Remind me', 'Nhắc tôi'],
    reminder: ['Task reminder', 'Nhắc việc'],
    color: ['Color', 'Màu'],
    noColor: ['No color', 'Không màu'],
    subtaskDone: ['Subtask done', 'Xong việc con'],
    removeSubtask: ['Remove subtask', 'Xoá việc con'],
    newSubtask: ['New subtask', 'Việc con mới'],
    addSubtask: ['Add subtask', 'Thêm việc con'],
    repeat: ['Repeat', 'Lặp lại'],
    noRepeat: ['No repeat', 'Không lặp'],
    daily: ['Daily', 'Hằng ngày'],
    weekly: ['Weekly', 'Hằng tuần'],
    monthly: ['Monthly', 'Hằng tháng'],
    delete: ['Delete', 'Xoá'],
} as const;

export const todoLanguage = useLocalStorage<'en' | 'vi'>('solidtime/todo-language', 'en');

export function todoText(key: keyof typeof messages): string {
    return messages[key][todoLanguage.value === 'vi' ? 1 : 0];
}
