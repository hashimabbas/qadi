import { Check } from 'lucide-react';
import { useTranslations } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * Bag → Details → Confirmation, and which one you are on.
 *
 * The order is three screens long and always was, but nothing said so.
 * A customer who has never bought here cannot tell a checkout that ends
 * in one form from one that ends in five, and the one place that
 * difference is decided is before they start. Naming the three and
 * marking the one in hand is the cheapest reassurance the flow has.
 *
 * Presentational only: the step is passed in by the page that knows
 * which it is, not inferred from a URL.
 */
const steps = ['bag', 'details', 'confirm'] as const;

export function OrderSteps({
    current,
    className,
}: {
    current: 1 | 2 | 3;
    className?: string;
}) {
    const { t } = useTranslations();

    return (
        <nav aria-label={t('steps.label')} className={className}>
            <ol className="flex items-center gap-2 sm:gap-3">
                {steps.map((key, index) => {
                    const position = index + 1;
                    const done = position < current;
                    const active = position === current;

                    return (
                        <li
                            key={key}
                            // `step`, not `page`: this is a position in a
                            // process, and a screen reader says so.
                            aria-current={active ? 'step' : undefined}
                            className="flex min-w-0 items-center gap-2 sm:gap-3"
                        >
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'grid size-6 shrink-0 place-items-center rounded-full border text-[0.65rem] font-semibold tabular-nums',
                                    done &&
                                        'border-gold/60 bg-gold/15 text-gold',
                                    active &&
                                        'border-gold bg-[image:var(--gradient-gold)] text-midnight',
                                    !done &&
                                        !active &&
                                        'border-sand/25 text-sand/40',
                                )}
                            >
                                {done ? (
                                    <Check className="size-3.5" />
                                ) : (
                                    position
                                )}
                            </span>

                            <span
                                className={cn(
                                    'truncate text-[0.68rem] tracking-[0.16em] uppercase',
                                    active
                                        ? 'text-gold'
                                        : done
                                          ? 'text-sand/70'
                                          : 'text-sand/40',
                                    // Only the step in hand is named on a
                                    // narrow screen; three uppercase words
                                    // and two rules do not fit 320px, and
                                    // the number carries the rest.
                                    !active && 'hidden sm:inline',
                                )}
                            >
                                {t(`steps.${key}`)}
                            </span>

                            {position < steps.length && (
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'h-px w-4 shrink-0 sm:w-8',
                                        done ? 'bg-gold/50' : 'bg-sand/20',
                                    )}
                                />
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
