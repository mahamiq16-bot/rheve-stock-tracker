import { useEffect, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import api from '../api';

const PHOTOS = [1, 2, 3, 4, 5, 6].map((n) => `/lookbook/${n}.jpg`);
const VIDEO = '/lookbook/hero.mp4';

const reduceMotion = () =>
  typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const greeting = () => {
  const h = new Date().getHours();
  if (h < 12) return 'Good morning';
  if (h < 18) return 'Good afternoon';
  return 'Good evening';
};

const arrow = {
  width: 36, height: 36, borderRadius: '50%', border: '1px solid rgba(255,255,255,.6)',
  background: 'rgba(0,0,0,.25)', color: '#fff', cursor: 'pointer', fontSize: 16, padding: 0,
};

export default function LookbookHero({ units, needRestock }) {
  const [photos, setPhotos] = useState([]);
  const [index, setIndex] = useState(0);
  const [paused, setPaused] = useState(false);
  const [name, setName] = useState('');
  const [videoReady, setVideoReady] = useState(false);
  const [videoFailed, setVideoFailed] = useState(false);

  const useVideo = !reduceMotion() && !videoFailed;

  // only keep the photos that really exist in public/lookbook
  useEffect(() => {
    let alive = true;
    Promise.all(
      PHOTOS.map((src) => new Promise((resolve) => {
        const img = new Image();
        img.onload = () => resolve(src);
        img.onerror = () => resolve(null);
        img.src = src;
      }))
    ).then((list) => { if (alive) setPhotos(list.filter(Boolean)); });
    return () => { alive = false; };
  }, []);

  useEffect(() => {
    api.get('/user').then((res) => setName((res.data.name || '').split(' ')[0])).catch(() => {});
  }, []);

  // the slideshow only runs when there is no video playing
  useEffect(() => {
    if (videoReady || paused || photos.length < 2 || reduceMotion()) return undefined;
    const timer = setInterval(() => setIndex((i) => (i + 1) % photos.length), 5500);
    return () => clearInterval(timer);
  }, [videoReady, paused, photos.length]);

  const current = photos.length ? photos[index % photos.length] : null;
  const go = (step) => setIndex((i) => (i + step + photos.length) % photos.length);

  return (
    <motion.div
      initial={{ opacity: 0, y: 24 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ duration: 0.6 }}
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
      style={{ position: 'relative', height: 300, borderRadius: 12, overflow: 'hidden', background: '#1a1a1a', marginBottom: 24 }}
    >
      <AnimatePresence>
        {current && (
          <motion.img
            key={current}
            src={current}
            alt=""
            initial={{ opacity: 0, scale: 1.08 }}
            animate={{ opacity: 1, scale: 1 }}
            exit={{ opacity: 0 }}
            transition={{ opacity: { duration: 1.2 }, scale: { duration: 6, ease: 'linear' } }}
            style={{ position: 'absolute', inset: 0, width: '100%', height: '100%', objectFit: 'cover', objectPosition: 'center 35%' }}
          />
        )}
      </AnimatePresence>

      {useVideo && (
        <video
          src={VIDEO}
          autoPlay
          muted
          loop
          playsInline
          preload="auto"
          onLoadedData={() => setVideoReady(true)}
          onError={() => { setVideoReady(false); setVideoFailed(true); }}
          style={{
            position: 'absolute', inset: 0, width: '100%', height: '100%', objectFit: 'cover',
            opacity: videoReady ? 1 : 0, transition: 'opacity 1s',
          }}
        />
      )}

      <div style={{ position: 'absolute', inset: 0, background: 'linear-gradient(90deg, rgba(0,0,0,.7) 0%, rgba(0,0,0,.25) 55%, rgba(0,0,0,0) 100%)' }} />

      <div style={{ position: 'absolute', left: 32, bottom: 32, color: '#fff', maxWidth: 520 }}>
        <div style={{ letterSpacing: '0.25em', fontSize: 12, marginBottom: 10 }}>&bull; RHEVE &middot; STOCK OVERVIEW &bull;</div>
        <div style={{ fontSize: 32, lineHeight: 1.15, marginBottom: 8 }}>
          {greeting()}{name ? `, ${name}` : ''}
        </div>
        <div style={{ fontSize: 15, opacity: 0.9 }}>
          {Number(units).toLocaleString()} units on the shelves
          {needRestock > 0 ? ` \u00b7 ${needRestock} need restocking` : ' \u00b7 nothing needs restocking'}
        </div>
      </div>

      {!videoReady && photos.length > 1 && (
                <div style={{ position: 'absolute', right: 24, top: 24, display: 'flex', alignItems: 'center', gap: 10 }}>
          <button type="button" aria-label="Previous photo" style={arrow} onClick={() => go(-1)}>&lsaquo;</button>
          {photos.map((src, i) => (
            <button
              key={src}
              type="button"
              aria-label={`Show photo ${i + 1}`}
              onClick={() => setIndex(i)}
              style={{
                width: i === index % photos.length ? 22 : 8, height: 8, borderRadius: 4, border: 'none', padding: 0,
                background: i === index % photos.length ? '#fff' : 'rgba(255,255,255,.5)', cursor: 'pointer', transition: 'width .3s',
              }}
            />
          ))}
          <button type="button" aria-label="Next photo" style={arrow} onClick={() => go(1)}>&rsaquo;</button>
        </div>
      )}
    </motion.div>
  );
}