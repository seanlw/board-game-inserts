import { useEffect } from 'react';
import { Route, Routes, useLocation, useParams } from 'react-router-dom';
import { Navbar } from '@/components/layout/navbar';
import { Footer } from '@/components/layout/footer';
import { HomePage } from '@/pages/home';
import { CollectionPage } from '@/pages/collection';
import { GamePage } from '@/pages/game';
import { BrowsePage } from '@/pages/browse';
import { NotFoundPage } from '@/pages/not-found';

/** New pages start at the top; filter changes (same path) keep their scroll position. */
function ScrollToTop() {
  const { pathname } = useLocation();
  useEffect(() => {
    window.scrollTo({ top: 0, behavior: 'instant' });
  }, [pathname]);
  return null;
}

// Keyed on the route param so moving to another user or game starts from a clean slate.
function KeyedCollectionPage() {
  const { username } = useParams();
  return <CollectionPage key={username} />;
}

function KeyedGamePage() {
  const { bggId } = useParams();
  return <GamePage key={bggId} />;
}

function App() {
  return (
    <div className="flex min-h-screen flex-col">
      <ScrollToTop />
      <Navbar />
      <main className="container mx-auto flex-1 px-4 py-6 pb-16 lg:px-8 lg:py-8">
        <Routes>
          <Route path="/" element={<HomePage />} />
          <Route path="/u/:username" element={<KeyedCollectionPage />} />
          <Route path="/games/:bggId" element={<KeyedGamePage />} />
          <Route path="/browse" element={<BrowsePage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </main>
      <Footer />
    </div>
  );
}

export default App;
