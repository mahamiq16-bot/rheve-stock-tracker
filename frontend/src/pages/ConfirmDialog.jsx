import { useEffect, useRef } from 'react';
import { AnimatePresence, motion } from 'framer-motion';

// Rheve-styled replacement for the browser's built-in confirm box
export default function ConfirmDialog({
  open,
  title = 'Are you sure?',
  message,
  confirmLabel = 'Confirm',
  cancelLabel = 'Cancel',
  danger = false,
  onConfirm,
  onCancel,
}) {
  const cancelRef = useRef(null);

  useEffect(() => {
    if (!open) return undefined;
    cancelRef.current?.focus();
    const onKey = (e) => { if (e.key === 'Escape') onCancel(); };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [open, onCancel]);

  return (
    <AnimatePresence>
      {open && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          transition={{ duration: 0.18 }}
          onClick={onCancel}
          style={{
            position: 'fixed', inset: 0, zIndex: 1000, background: 'rgba(17,17,17,.45)',
            display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 16,
          }}
        >
          <motion.div
            role="dialog"
            aria-modal="true"
            aria-label={title}
            initial={{ opacity: 0, y: 24, scale: 0.96 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: 12, scale: 0.98 }}
            transition={{ type: 'spring', stiffness: 260, damping: 24 }}
            onClick={(e) => e.stopPropagation()}
            style={{
              background: '#fff', borderRadius: 12, padding: 28, width: '100%', maxWidth: 420,
              boxShadow: '0 20px 60px rgba(0,0,0,.25)', textAlign: 'center',
            }}
          >
            <img src="/rheve-logo.png" alt="" style={{ width: 54, height: 'auto', marginBottom: 14 }} />
            <div style={{ letterSpacing: '0.2em', fontSize: 12, textTransform: 'uppercase', marginBottom: 10 }}>{title}</div>
            <p style={{ margin: '0 0 22px', lineHeight: 1.5 }}>{message}</p>
            <div style={{ display: 'flex', gap: 12, justifyContent: 'center' }}>
              <button type="button" className="secondary" ref={cancelRef} onClick={onCancel}>{cancelLabel}</button>
              <button
                type="button"
                onClick={onConfirm}
                style={danger ? { background: '#b00020', borderColor: '#b00020' } : undefined}
              >
                {confirmLabel}
              </button>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}