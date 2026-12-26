/**
 * One colour per trip action, shared by the trip and road trip pages so an
 * action looks the same wherever it appears. Use on `outline` or `secondary`
 * buttons; deleting keeps the `destructive` variant.
 */
export const tripActionColors = {
    anotherPhoto:
        'border border-violet-300 bg-violet-100 text-violet-700 hover:bg-violet-200 hover:text-violet-900 dark:border-violet-500/40 dark:bg-violet-950 dark:text-violet-200 dark:hover:bg-violet-900 dark:hover:text-violet-100',
    uploadPhoto:
        'border border-cyan-300 bg-cyan-100 text-cyan-800 hover:bg-cyan-200 hover:text-cyan-900 dark:border-cyan-500/40 dark:bg-cyan-950 dark:text-cyan-200 dark:hover:bg-cyan-900 dark:hover:text-cyan-100',
    expandPhoto:
        'border border-indigo-300 bg-indigo-100 text-indigo-700 hover:bg-indigo-200 hover:text-indigo-900 dark:border-indigo-500/40 dark:bg-indigo-950 dark:text-indigo-200 dark:hover:bg-indigo-900 dark:hover:text-indigo-100',
    favorite:
        'border border-pink-300 bg-pink-100 text-pink-700 hover:bg-pink-200 hover:text-pink-900 dark:border-pink-500/40 dark:bg-pink-950 dark:text-pink-200 dark:hover:bg-pink-900 dark:hover:text-pink-100',
    edit: 'border border-yellow-300 bg-yellow-100 text-yellow-800 hover:bg-yellow-200 hover:text-yellow-900 dark:border-yellow-500/40 dark:bg-yellow-950 dark:text-yellow-200 dark:hover:bg-yellow-900 dark:hover:text-yellow-100',
    share: 'border border-emerald-300 bg-emerald-100 text-emerald-700 hover:bg-emerald-200 hover:text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-950 dark:text-emerald-200 dark:hover:bg-emerald-900 dark:hover:text-emerald-100',
    copy: 'border border-blue-300 bg-blue-100 text-blue-700 hover:bg-blue-200 hover:text-blue-900 dark:border-blue-500/40 dark:bg-blue-950 dark:text-blue-200 dark:hover:bg-blue-900 dark:hover:text-blue-100',
    download:
        'border border-lime-300 bg-lime-100 text-lime-800 hover:bg-lime-200 hover:text-lime-900 dark:border-lime-500/40 dark:bg-lime-950 dark:text-lime-200 dark:hover:bg-lime-900 dark:hover:text-lime-100',
    close: 'border border-orange-300 bg-orange-100 text-orange-700 hover:bg-orange-200 hover:text-orange-900 dark:border-orange-500/40 dark:bg-orange-950 dark:text-orange-200 dark:hover:bg-orange-900 dark:hover:text-orange-100',
    reopen: 'border border-teal-300 bg-teal-100 text-teal-700 hover:bg-teal-200 hover:text-teal-900 dark:border-teal-500/40 dark:bg-teal-950 dark:text-teal-200 dark:hover:bg-teal-900 dark:hover:text-teal-100',
} as const;
