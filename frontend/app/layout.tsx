import type { Metadata } from 'next';
import { Inter } from 'next/font/google';
import './globals.css';
import { Toaster } from 'react-hot-toast';

const inter = Inter({ subsets: ['latin'] });

export const metadata: Metadata = {
  title: 'SEO Vari - SEO Analiz ve Sıra Takip Platformu',
  description: 'SEO uzmanları, ajanslar ve web site sahipleri için geliştirilmiş kapsamlı SEO analiz ve anahtar kelime sıra takip platformu.',
  keywords: 'SEO, analiz, anahtar kelime, sıra takip, Google, ranking',
  authors: [{ name: 'SEO Vari Team' }],
  viewport: 'width=device-width, initial-scale=1',
  robots: 'index, follow',
  openGraph: {
    title: 'SEO Vari - SEO Analiz ve Sıra Takip Platformu',
    description: 'SEO uzmanları, ajanslar ve web site sahipleri için geliştirilmiş kapsamlı SEO analiz ve anahtar kelime sıra takip platformu.',
    type: 'website',
    locale: 'tr_TR',
  },
  twitter: {
    card: 'summary_large_image',
    title: 'SEO Vari - SEO Analiz ve Sıra Takip Platformu',
    description: 'SEO uzmanları, ajanslar ve web site sahipleri için geliştirilmiş kapsamlı SEO analiz ve anahtar kelime sıra takip platformu.',
  },
};

export default function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <html lang="tr">
      <body className={inter.className}>
        {children}
        <Toaster
          position="top-right"
          toastOptions={{
            duration: 4000,
            style: {
              background: '#363636',
              color: '#fff',
            },
            success: {
              duration: 3000,
              iconTheme: {
                primary: '#22c55e',
                secondary: '#fff',
              },
            },
            error: {
              duration: 5000,
              iconTheme: {
                primary: '#ef4444',
                secondary: '#fff',
              },
            },
          }}
        />
      </body>
    </html>
  );
}

