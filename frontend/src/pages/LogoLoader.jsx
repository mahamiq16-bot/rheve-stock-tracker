import { motion } from 'framer-motion';

const reduceMotion = () =>
  typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// the Rheve logo breathing softly with a thin line sweeping under it
export default function LogoLoader({ label = 'Loading' }) {
  const still = reduceMotion();

  return (
    <div
      role="status"
      aria-label={label}
      style={{ minHeight: 320, display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: 20 }}
    >
      <motion.img
        src="/rheve-logo.png"
        alt=""
        style={{ width: 90, height: 'auto' }}
        animate={still ? undefined : { opacity: [0.35, 1, 0.35], scale: [0.96, 1.04, 0.96] }}
        transition={{ duration: 2, repeat: Infinity, ease: 'easeInOut' }}
      />
      <div style={{ width: 120, height: 2, background: '#e5e5e0', overflow: 'hidden', borderRadius: 1 }}>
        <motion.div
          style={{ width: 48, height: '100%', background: '#111' }}
          animate={still ? undefined : { x: [-48, 120] }}
          transition={{ duration: 1.2, repeat: Infinity, ease: 'easeInOut' }}
        />
      </div>
      <div style={{ fontSize: 11, letterSpacing: '0.3em', textTransform: 'uppercase', color: '#777' }}>{label}</div>
    </div>
  );
}