import { useEffect } from 'react'
import { page } from './content'
import './landing.css'
import { ScrollTrigger } from './motion'
import { Footer, LastCall } from './sections/Closing'
import { Faq } from './sections/Faq'
import { Features } from './sections/Features'
import { Hero } from './sections/Hero'
import { LoanExample } from './sections/LoanExample'
import { Privacy } from './sections/Privacy'
import { Proof } from './sections/Proof'
import { Reads } from './sections/Reads'
import { Steps } from './sections/Steps'
import { TopBar } from './sections/TopBar'

/** The page order. Move, add or remove a line here; each section stands on its own. */
const sections = [Hero, Reads, Steps, Proof, Features, LoanExample, Privacy, Faq, LastCall]

export function LandingPage() {
  useEffect(() => {
    const before = document.title
    document.title = page.title
    // Places on the page are measured again once its own letters are there.
    void document.fonts?.ready.then(() => ScrollTrigger.refresh())
    return () => {
      document.title = before
    }
  }, [])

  return (
    <div className="landing">
      <TopBar />
      <main>
        {sections.map((Section) => (
          <Section key={Section.name} />
        ))}
      </main>
      <Footer />
    </div>
  )
}
