import { useEffect } from 'react'
import { page } from './content'
import './landing.css'
import { Faq } from './sections/Faq'
import { Footer } from './sections/Footer'
import { Scenes } from './sections/Scenes'
import { TopBar } from './sections/TopBar'

/** The scenes and their order are in content.ts. The shapes they show are in stage/shapes.ts. */
export function LandingPage() {
  useEffect(() => {
    const before = document.title
    document.title = page.title
    return () => {
      document.title = before
    }
  }, [])

  return (
    <div className="landing">
      <TopBar />
      <main>
        <Scenes />
        <Faq />
      </main>
      <Footer />
    </div>
  )
}
