
import { useEffect, useState } from 'react'
import { api } from './api.js'

export default function App() {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)
  const [words, setWords] = useState([])
  const [pending, setPending] = useState([])
  const [search, setSearch] = useState('')
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [view, setView] = useState('dictionary')
  const [selected, setSelected] = useState(null)
  const [details, setDetails] = useState({ definitions: [], examples: [] })

  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')

  const [word, setWord] = useState('')
  const [part, setPart] = useState('Noun')
  const [english, setEnglish] = useState('')
  const [filipino, setFilipino] = useState('')
  const [sentence, setSentence] = useState('')
  const [translation, setTranslation] = useState('')

  async function loadWords(term = '') {
    const data = await api.get(
      `words.php?search=${encodeURIComponent(term)}`
    )
    setWords(data.words || [])
  }

  async function loadPending() {
    const data = await api.get('review.php')
    setPending(data.words || [])
  }

  useEffect(() => {
    async function start() {
      try {
        const data = await api.get('me.php')
        setUser(data.user)
      } catch {
        setUser(null)
      }

      try {
        await loadWords()
      } catch (e) {
        setError(e.message)
      } finally {
        setLoading(false)
      }
    }

    start()
  }, [])

  useEffect(() => {
    if (user?.role === 'moderator') {
      loadPending().catch(e => setError(e.message))
    }
  }, [user])

  async function login(e) {
    e.preventDefault()
    setError('')
    setMessage('')

    try {
      const data = await api.post('login.php', {
        username,
        password,
      })

      setUser(data.user)
      setUsername('')
      setPassword('')
      setView('dictionary')
      await loadWords()
      setMessage('Welcome to DiksyonaryoTanaw!')
    } catch (e) {
      setError(e.message)
    }
  }

  async function logout() {
    try {
      await api.post('logout.php')
    } catch (e) {
      setError(e.message)
    }

    setUser(null)
    setView('dictionary')
    setSelected(null)
    setMessage('You have logged out.')
    loadWords().catch(e => setError(e.message))
  }

  async function searchWords(e) {
    e.preventDefault()
    setError('')
    setSelected(null)

    try {
      await loadWords(search)
    } catch (e) {
      setError(e.message)
    }
  }

  async function submitWord(e) {
    e.preventDefault()
    setError('')
    setMessage('')

    try {
      const result = await api.post('words.php', {
        dialect_word: word,
      })

      const wordId = result.word_id

      // Add the definition if supplied.
      if (english.trim() && filipino.trim()) {
        await api.post('definitions.php', {
          word_id: wordId,
          part_of_speech: part,
          english_definition: english,
          filipino_definition: filipino,
        })
      }

      // Add the example if supplied.
      if (sentence.trim() && translation.trim()) {
        await api.post('examples.php', {
          word_id: wordId,
          sentence,
          translation,
        })
      }

      setWord('')
      setEnglish('')
      setFilipino('')
      setSentence('')
      setTranslation('')

      setMessage(result.message)
      setView('dictionary')
      await loadWords()
    } catch (e) {
      setError(e.message)
    }
  }

  async function openWord(item) {
    setSelected(item)
    setError('')

    try {
      const [definitions, examples] = await Promise.all([
        api.get(`definitions.php?word_id=${item.word_id}`),
        api.get(`examples.php?word_id=${item.word_id}`),
      ])

      setDetails({
        definitions: definitions.definitions || [],
        examples: examples.examples || [],
      })
    } catch (e) {
      setError(e.message)
      setDetails({ definitions: [], examples: [] })
    }
  }

  async function reviewWord(id, status) {
    setError('')
    setMessage('')

    try {
      await api.put('review.php', {
        word_id: id,
        status,
      })

      setMessage(`Word ${status} successfully.`)
      await loadPending()
      await loadWords(search)
    } catch (e) {
      setError(e.message)
    }
  }

  if (loading) {
    return <div className="boot">Loading DiksyonaryoTanaw...</div>
  }

  return (
    <div className="shell">
      <header className="topbar">
        <div className="topbar-inner">
          <a className="brand" href="#">
            <span className="brand-icon">D</span>
            DiksyonaryoTanaw
          </a>

          <nav className="nav">
            <button onClick={() => {
              setView('dictionary')
              setSelected(null)
            }}>
              Dictionary
            </button>

            {user?.role === 'contributor' && (
              <button onClick={() => setView('submit')}>
                Submit Word
              </button>
            )}

            {user?.role === 'moderator' && (
              <button onClick={() => setView('review')}>
                Review Words ({pending.length})
              </button>
            )}

            {user ? (
              <div className="who">
                <span>{user.full_name}</span>
                <span className="role">{user.role}</span>
                <button className="btn ghost" onClick={logout}>
                  Logout
                </button>
              </div>
            ) : (
              <button onClick={() => setView('login')}>
                Login
              </button>
            )}
          </nav>
        </div>
      </header>

      <main className="page">
        {error && <div className="notice error">{error}</div>}
        {message && <div className="notice success">{message}</div>}

        {view === 'login' && (
          <section className="card login-card">
            <div className="login-brand">
              <span className="brand-icon large">D</span>
              <div>
                <h1>Welcome Back</h1>
                <p className="muted">Sign in to DiksyonaryoTanaw</p>
              </div>
            </div>

            <form onSubmit={login} className="form">
              <label>Username
                <input
                  value={username}
                  onChange={e => setUsername(e.target.value)}
                  placeholder="Enter username"
                  required
                />
              </label>

              <label>Password
                <input
                  type="password"
                  value={password}
                  onChange={e => setPassword(e.target.value)}
                  placeholder="Enter password"
                  required
                />
              </label>

              <button className="btn primary block">
                Sign In
              </button>
            </form>

         <div className="demo-accounts">
         <h3>Demo Accounts</h3>
         <p className="hint">Use these accounts to test the system.</p>

           <div className="demo-account">
           <strong>Contributor Account</strong>
           <p>Username: <code>contributor1</code></p>
           <p>Password: <code>password</code></p>
           </div>

          <div className="demo-account">
          <strong>Moderator Account</strong>
          <p>Username: <code>moderator1</code></p>
          <p>Password: <code>password</code></p>
          </div>
          </div>

          </section>
        )}

        {view === 'dictionary' && (
          <>
            <section className="hero">
              <p className="eyebrow">COMMUNITY DIALECT DICTIONARY</p>
              <h1>Preserving Our Local Words.</h1>
              <p>
                Discover, learn, and preserve the dialect words
                of our community.
              </p>

              <form className="search" onSubmit={searchWords}>
                <input
                  value={search}
                  onChange={e => setSearch(e.target.value)}
                  placeholder="Search dialect words or meanings..."
                />
                <button className="btn primary">Search</button>
              </form>
            </section>

            <div className="page-head">
              <div>
                <h2>Community Dictionary</h2>
                <p className="muted">
                  Browse approved words and their meanings.
                </p>
              </div>
              <span className="count">{words.length} words</span>
            </div>

            <section className="word-grid">
              {words.map(item => (
                <article className="card word-card" key={item.word_id}>
                  <span className={`pill pill-${item.status}`}>
                    {item.status}
                  </span>

                  <h2>{item.dialect_word}</h2>
                  <p className="muted">Community contribution</p>

                  <button
                    className="btn ghost"
                    onClick={() => openWord(item)}
                  >
                    View meaning →
                  </button>
                </article>
              ))}

              {words.length === 0 && (
                <div className="card empty">
                  No dictionary words found.
                </div>
              )}
            </section>

            {selected && (
              <section className="card detail-card">
                <div className="page-head">
                  <h2>{selected.dialect_word}</h2>
                  <button
                    className="btn ghost"
                    onClick={() => setSelected(null)}
                  >
                    Close
                  </button>
                </div>

                <h3>Definitions</h3>
                {details.definitions.map(d => (
                  <div className="detail-item" key={d.definition_id}>
                    <span className="pill">{d.part_of_speech}</span>
                    <p><b>English:</b> {d.english_definition}</p>
                    <p><b>Filipino:</b> {d.filipino_definition}</p>
                  </div>
                ))}

                <h3>Example Sentences</h3>
                {details.examples.map(ex => (
                  <div className="detail-item" key={ex.example_id}>
                    <p>{ex.sentence}</p>
                    <p className="muted">{ex.translation}</p>
                  </div>
                ))}

                {details.definitions.length === 0 &&
                  details.examples.length === 0 && (
                    <p className="muted">No additional details available.</p>
                  )}
              </section>
            )}
          </>
        )}

        {view === 'submit' && user?.role === 'contributor' && (
          <section className="card form-card">
            <div className="page-head">
              <div>
                <h1>Contribute a Word</h1>
                <p className="muted">
                  Share a local dialect word with the community.
                </p>
              </div>
            </div>

            <form onSubmit={submitWord} className="form">
              <label>Dialect Word *
                <input
                  value={word}
                  onChange={e => setWord(e.target.value)}
                  maxLength={100}
                  placeholder="Enter local dialect word"
                  required
                />
              </label>

              <label>Part of Speech
                <select value={part} onChange={e => setPart(e.target.value)}>
                  <option>Noun</option>
                  <option>Verb</option>
                  <option>Adjective</option>
                  <option>Adverb</option>
                  <option>Other</option>
                </select>
              </label>

              <label>English Definition
                <textarea
                  value={english}
                  onChange={e => setEnglish(e.target.value)}
                  placeholder="Enter English meaning"
                />
              </label>

              <label>Filipino Definition
                <textarea
                  value={filipino}
                  onChange={e => setFilipino(e.target.value)}
                  placeholder="Enter Filipino meaning"
                />
              </label>

              <label>Example Sentence
                <textarea
                  value={sentence}
                  onChange={e => setSentence(e.target.value)}
                  placeholder="Enter example sentence"
                />
              </label>

              <label>Sentence Translation
                <textarea
                  value={translation}
                  onChange={e => setTranslation(e.target.value)}
                  placeholder="Enter Filipino or English translation"
                />
              </label>

              <p className="hint">
                New submissions will be marked pending until
                approved by a moderator.
              </p>

              <button className="btn primary">
                Submit Word
              </button>
            </form>
          </section>
        )}

        {view === 'review' && user?.role === 'moderator' && (
          <>
            <div className="page-head">
              <div>
                <h1>Moderator Dashboard</h1>
                <p className="muted">
                  Review community word submissions.
                </p>
              </div>
              <span className="count">
                {pending.length} pending
              </span>
            </div>

            <section className="card">
              {pending.map(item => (
                <div className="review-item" key={item.word_id}>
                  <div>
                    <h2>{item.dialect_word}</h2>
                    <p className="muted">
                      Submitted by: {item.submitted_by_name}
                    </p>
                    <span className="pill pill-pending">Pending</span>
                  </div>

                  <div className="actions">
                    <button
                      className="btn primary"
                      onClick={() => reviewWord(item.word_id, 'approved')}
                    >
                      Approve
                    </button>

                    <button
                      className="btn danger"
                      onClick={() => reviewWord(item.word_id, 'rejected')}
                    >
                      Reject
                    </button>
                  </div>
                </div>
              ))}

              {pending.length === 0 && (
                <p className="muted">No pending submissions.</p>
              )}
            </section>
          </>
        )}
      </main>

      <footer className="foot">
        DiksyonaryoTanaw · Community Dialect Dictionary · IT304
      </footer>
    </div>
  )
}
