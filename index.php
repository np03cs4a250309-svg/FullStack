<?php
  require_once 'functions.php';

  $featuredCourses = [
    [
      "title" => "Web Development Basics",
      "description" => "Learn HTML, CSS and how to build your first responsive website.",
      "image" => "https://images.unsplash.com/photo-1461749280684-dccba630e2f6?w=600&q=80",
      "alt" => "Code displayed on a laptop screen",
      "link" => "https://developer.mozilla.org/en-US/docs/Learn",
      "category" => [
        "Level" => "Beginner",
        "Length" => "8 weeks",
        "Format" => "Self-paced"
      ]
    ],
    [
      "title" => "Applied Mathematics",
      "description" => "Practice algebra, statistics and problem solving with worked examples.",
      "image" => "https://images.unsplash.com/photo-1509228468518-180dd4864904?w=600&q=80",
      "alt" => "Mathematics equations written on a page",
      "link" => "https://www.khanacademy.org/math",
      "category" => [
        "Level" => "Intermediate",
        "Length" => "10 weeks",
        "Format" => "Weekly quizzes"
      ]
    ],
    [
      "title" => "Academic Writing",
      "description" => "Improve your essays, referencing and research skills.",
      "image" => "https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=600&q=80",
      "alt" => "Student writing notes at a desk",
      "link" => "https://owl.purdue.edu/owl/purdue_owl.html",
      "category" => [
        "Level" => "Beginner",
        "Length" => "6 weeks",
        "Format" => "Templates included"
      ]
    ],
    [
      "title" => "Introduction to Science",
      "description" => "Explore the basics of physics, chemistry and biology.",
      "image" => "https://images.unsplash.com/photo-1532094349884-543bc11b234d?w=600&q=80",
      "alt" => "Science laboratory equipment on a table",
      "link" => "https://www.khanacademy.org/science",
      "category" => [
        "Level" => "Beginner",
        "Length" => "12 weeks",
        "Format" => "Lab guides"
      ]
    ]
  ];

  $beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
  $courseSummaries = getCourseSummaries($featuredCourses);
  $totalWeeks = getTotalWeeks($featuredCourses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LearnHub - Student Learning Resource Platform</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

  <header class="site-header">
    <div class="brand">
      <h1>LearnHub</h1>
      <p>Your place for learning resources</p>
    </div>
    <nav class="main-nav">
      <ul>
        <li><a href="#home">Home</a></li>
        <li><a href="#courses">Courses</a></li>
        <li><a href="#materials">Study Materials</a></li>
        <li><a href="#multimedia">Multimedia</a></li>
        <li><a href="#announcements">Announcements</a></li>
        <li><a href="#contact">Contact</a></li>
      </ul>
    </nav>
  </header>

  <div class="page-layout">

    <main>

      <section id="home" class="hero">
        <figure>
          <img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=1200&q=80" alt="Rows of books on shelves in a quiet library">
          <figcaption>Libraries and online resources help students learn at their own pace.</figcaption>
        </figure>
        <div class="hero-text">
          <h2>Welcome to LearnHub</h2>
          <p>LearnHub gives students easy access to courses, study materials, tutorials, videos and audio lessons in one organised place. Browse the sections below to start learning.</p>
          <a class="button" href="#courses">Explore Courses</a>
        </div>
      </section>

      <section id="courses">
        <h2>Featured Courses</h2>
        <div class="card-grid">
          <?php foreach ($featuredCourses as $course): ?>
          <article class="card">
            <img src="<?= $course["image"] ?>" alt="<?= $course["alt"] ?>">
            <h3><?= $course["title"] ?></h3>
            <p><?= $course["description"] ?></p>
            <ul>
              <li><?= formatDuration((int) $course["category"]["Length"]) ?></li>
              <li><?= $course["category"]["Level"] ?> level</li>
              <li><?= $course["category"]["Format"] ?></li>
            </ul>
            <a href="<?= $course["link"] ?>" target="_blank" rel="noopener">View course</a>
          </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section id="beginner-courses">
        <h2>Beginner Courses</h2>
        <div class="card-grid">
          <?php foreach ($beginnerCourses as $course): ?>
          <article class="card">
            <img src="<?= $course["image"] ?>" alt="<?= $course["alt"] ?>">
            <h3><?= $course["title"] ?></h3>
            <p><?= $course["description"] ?></p>
            <ul>
              <li><?= formatDuration((int) $course["category"]["Length"]) ?></li>
              <li><?= $course["category"]["Level"] ?> level</li>
              <li><?= $course["category"]["Format"] ?></li>
            </ul>
            <a href="<?= $course["link"] ?>" target="_blank" rel="noopener">View course</a>
          </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section id="course-summary">
        <h2>Course at a Glance</h2>
        <ul>
          <?php foreach ($courseSummaries as $summary): ?>
          <li><?= $summary ?></li>
          <?php endforeach; ?>
        </ul>
        <p>Total study time: <?= formatDuration($totalWeeks) ?></p>
      </section>

      <section id="materials">
        <h2>Study Materials</h2>
        <p>Download or open these resources to support your studies.</p>
        <div class="materials-list">
          <article>
            <h3>Lecture Notes</h3>
            <p>Summaries of key topics from each module.</p>
            <a href="https://openstax.org/" target="_blank" rel="noopener">Browse notes</a>
          </article>
          <article>
            <h3>Practice Worksheets</h3>
            <p>Exercises with answers to test your understanding.</p>
            <a href="https://www.khanacademy.org/" target="_blank" rel="noopener">Open worksheets</a>
          </article>
          <article>
            <h3>E-Books</h3>
            <p>Free textbooks and reading lists.</p>
            <a href="https://www.gutenberg.org/" target="_blank" rel="noopener">Read e-books</a>
          </article>
          <article>
            <h3>Past Papers</h3>
            <p>Previous exam questions for revision.</p>
            <a href="#contact">Request papers</a>
          </article>
        </div>
      </section>

      <section id="multimedia">
        <h2>Multimedia Lessons</h2>

        <article class="media-block">
          <h3>Video Lesson</h3>
          <video controls poster="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=800&q=80">
            <source src="https://www.w3schools.com/html/mov_bbb.mp4" type="video/mp4">
            Your browser does not support the video element.
          </video>
          <p>Watch this sample video lesson. <a href="https://www.w3schools.com/html/mov_bbb.mp4" target="_blank" rel="noopener">Open video link</a></p>
        </article>

        <article class="media-block">
          <h3>Audio Lesson</h3>
          <audio controls>
            <source src="https://www.w3schools.com/html/horse.mp3" type="audio/mpeg">
            Your browser does not support the audio element.
          </audio>
          <p>Listen to this sample audio lesson. <a href="https://www.w3schools.com/html/horse.mp3" target="_blank" rel="noopener">Open audio link</a></p>
        </article>

        <figure class="gallery-figure">
          <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=900&q=80" alt="Group of students studying together outdoors">
          <figcaption>Group study sessions help students share ideas and learn together.</figcaption>
        </figure>
      </section>

      <section id="announcements">
        <h2>Announcements</h2>
        <article class="announcement">
          <h3>New Web Development Module</h3>
          <p>A new module on responsive design is now available.</p>
        </article>
        <article class="announcement">
          <h3>Revision Week</h3>
          <p>Revision materials will be uploaded before the end of the month.</p>
        </article>
        <article class="announcement">
          <h3>Library Hours Extended</h3>
          <p>Online library access is now open 24 hours a day.</p>
        </article>
      </section>

    </main>

    <aside class="sidebar">
      <section>
        <h2>Quick Links</h2>
        <ul>
          <li><a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN Web Docs</a></li>
          <li><a href="https://www.w3schools.com/" target="_blank" rel="noopener">W3Schools</a></li>
          <li><a href="https://www.khanacademy.org/" target="_blank" rel="noopener">Khan Academy</a></li>
          <li><a href="https://www.coursera.org/" target="_blank" rel="noopener">Coursera</a></li>
        </ul>
      </section>

      <section>
        <h2>Study Tips</h2>
        <ol>
          <li>Set a daily study schedule.</li>
          <li>Take short breaks.</li>
          <li>Review notes regularly.</li>
          <li>Practise with past papers.</li>
        </ol>
      </section>

      <section>
        <h2>Categories</h2>
        <ul>
          <li>Technology</li>
          <li>Mathematics</li>
          <li>Science</li>
          <li>Languages</li>
          <li>Business</li>
        </ul>
      </section>
    </aside>

  </div>

  <footer id="contact" class="site-footer">
    <div class="footer-grid">
      <section>
        <h2>LearnHub</h2>
        <p>A learning resource platform for students.</p>
      </section>
      <section>
        <h2>Contact</h2>
        <p>Email: support@learnhub.example</p>
        <p>Phone: +977 1 0000000</p>
      </section>
      <section>
        <h2>Explore</h2>
        <ul>
          <li><a href="#courses">Courses</a></li>
          <li><a href="#materials">Study Materials</a></li>
          <li><a href="#multimedia">Multimedia</a></li>
        </ul>
      </section>
    </div>
    <p class="copyright">&copy; 2026 LearnHub. All rights reserved.</p>
  </footer>

</body>
</html>
