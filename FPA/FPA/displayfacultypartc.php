<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

session_start();
include 'db.php'; // Your database connection

// --- DEBUG MODE ---
define('DEBUG', true);
// For debugging, ensure your 'db.php' has: mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// --- DATA FOR THE ENTIRE PART C FORM (FINAL & COMPLETE) ---
$data = [
    '1a' => [ // Part 1a: Institutional Development - FULL LIST FROM DOCUMENT
        "NBA Coordinator" => [
            ["task" => "Mock Inspection to each and every department per year", "points" => 10],
            ["task" => "Organize one awareness program for faculty (5 pts each, max 10)", "type" => "multiplier", "per_unit" => 5, "max" => 10],
            ["task" => "Steps taken to improve weakness mentioned during NBA visit", "points" => 5],
            ["task" => "Detailed report submitted after inspection to Principal", "points" => 5]
        ],
        "NAAC Criteria Coordinator" => [
            ["task" => "Presentation of Criteria content for AQAR submission on time", "points" => 15],
            ["task" => "Steps taken to improve the quantitative and qualitative matrices", "points" => 10],
            ["task" => "Improvisation in the proposed bench mark values", "points" => 5]
        ],
        "NIRF Coordinator" => [
            ["task" => "Maintaining the same ranking (innovation category band)", "points" => 15],
            ["task" => "Consistency improvement in the ranking", "points" => 10],
            ["task" => "Detailed report submitted after NIRF ranking list announcement", "points" => 5]
        ],
        "IQAC Coordinator" => [
            ["task" => "Presentation of AQAR and submission on time to NAAC", "points" => 15],
            ["task" => "Minimum two awareness program for faculty members", "points" => 5],
            ["task" => "Steps taken to improve quality initiatives for teaching/learning", "points" => 5],
            ["task" => "Detailed report submitted after inspection to Principal", "points" => 5]
        ],
        "ISO MR" => [
            ["task" => "Internal audit and external audit - Each 5 points", "points" => 10],
            ["task" => "Steps taken to improve the audit findings", "points" => 10],
            ["task" => "Detailed report submitted after inspection to Principal", "points" => 5],
            ["task" => "Non-conformity of 10% less than previous year", "points" => 5]
        ],
        "Academic Coordinator" => [
            ["task" => "Academic schedule preparation, circulation and follow up", "points" => 15],
            ["task" => "Communication to Anna University and follow-up (2 pts/dept, max 10)", "type" => "multiplier", "per_unit" => 2, "max" => 10],
            ["task" => "Naan Mudhalvan single point of contact coordination", "points" => 5]
        ],
        "Research Cell Coordinator" => [
            ["task" => "Target (50% - 80%) achieved in Publications, Patents, etc.", "points" => 5],
            ["task" => "Target (80% - 100%) achieved in Publications, Patents, etc.", "points" => 6]
        ],
        "Admission Coordinator" => [
            ["task" => "Coordinating a mega event for +2 students", "points" => 5],
            ["task" => "Formulating Admission Policy/Coordinating promotional activities", "points" => 15],
            ["task" => "More than 95% admission in all UG Programmes", "points" => 10]
        ],
        "Exam cell Incharge" => [
            ["task" => "Conduct of end semester examinations without any discrepancy", "points" => 10],
            ["task" => "Conduct of internal assessments & timely mark upload", "points" => 15],
            ["task" => "Maintaining less than 1% malpractice", "points" => 5]
        ],
        "Co-curricular coordinator" => [
            ["task" => "Coordinating all societies & conducting more than 90% of programmes", "points" => 15],
            ["task" => "Awards received for the institute (2 pts/award, max 10)", "type" => "multiplier", "per_unit" => 2, "max" => 10],
            ["task" => "Awards received by the individual professional society (Max 5 points)", "points" => 5]
        ],
        "Extracurricular coordinator" => [
            ["task" => "Coordinating and conduct of sports day", "points" => 10],
            ["task" => "Conducting awareness programs in Yoga, health etc.", "points" => 5],
            ["task" => "Awards for institute in team event (2 pts/award, max 10)", "type" => "multiplier", "per_unit" => 2, "max" => 10],
            ["task" => "Awards for individuals (0.5 pts/award, max 5)", "type" => "multiplier", "per_unit" => 0.5, "max" => 5]
        ],
        "Training and Placement Coordinator" => [
            ["task" => "2 training programs per semester", "points" => 5],
            ["task" => "Placed students count (>10 LPA) is 10% > previous year", "points" => 5],
            ["task" => "Higher salary package (> 6 LPA) percentage", "points" => 5],
            ["task" => "Percentage placement in core companies", "points" => 5],
            ["task" => "Average salary achievement", "points" => 2],
            ["task" => "Placement through corporate contest", "points" => 3]
        ],
        "EDC Coordinator" => [
            ["task" => "Conducting awareness programme about entrepreneurship (5 pts/program)", "type" => "multiplier", "per_unit" => 5, "max" => 25],
            ["task" => "Generation of 5 entrepreneurs per year", "points" => 10]
        ],
        "MSME Incubatee Incharge" => [
            ["task" => "Coordinating idea submission in the portal", "points" => 10],
            ["task" => "Arrangement of jury and scrutinize the ideas", "points" => 5],
            ["task" => "Organizing the success story event for the fresher's", "points" => 5],
            ["task" => "Carry over the fund flow process (SPOC)", "points" => 10]
        ],
        "IIC Coordinator" => [
            ["task" => "Maintaining the same star rating", "points" => 15],
            ["task" => "Improvements in the star rating", "points" => 10],
            ["task" => "Initiatives towards startup", "points" => 5]
        ],
        "IIIC Coordinator" => [
            ["task" => "Maintaining 40+ functional MoU's", "points" => 25],
            ["task" => "Maintaining 30 - 40 functional MoU's", "points" => 20],
            ["task" => "Maintaining 20 - 30 functional MoU's", "points" => 15],
            ["task" => "Maintaining less than 20 functional MoU's", "points" => 10],
            ["task" => "Creating linkage and signing MoU (1 pt/MoU, max 5)", "type" => "multiplier", "per_unit" => 1, "max" => 5]
        ],
        "Online course Coordinator" => [
            ["task" => ">50% of college strength completed NPTEL/Coursera", "points" => 30],
            ["task" => "30% to 50% of college strength completed NPTEL/Coursera", "points" => 25],
            ["task" => "10% to 30% of college strength completed NPTEL/Coursera", "points" => 20]
        ],
        "Career Guidance Cell" => [
            ["task" => "Number of event organized more than three per semester", "points" => 10],
            ["task" => "90% of students opted for higher studies (Previous batch)", "points" => 10],
            ["task" => "10% of students obtained score in GATE (Previous batch)", "points" => 10]
        ],
        "Hostel Deputy Warden" => [
            ["task" => "Hostel stock maintenance, allocation of rooms & fees collection", "points" => 5],
            ["task" => "Hostel meeting, mess committee constitution", "points" => 5],
            ["task" => "Allocation and Monitoring hostel study hour duty", "points" => 5],
            ["task" => "Hostel day celebration", "points" => 5],
            ["task" => "Conduct of safety and health awareness programmes", "points" => 5],
            ["task" => "Feedback collection and action taken", "points" => 5]
        ],
        "Alumni Association Coordinator" => [
            ["task" => "Conduct of Alumni Meet (Once in a Year)", "points" => 10],
            ["task" => "Enrollment of all the Alumni in Almashine portal", "points" => 10]
        ],
        "NSS Coordinator" => [
            ["task" => "Completion of 90% of the scheduled event", "points" => 10],
            ["task" => "Receiving award and recognition for extension activity", "points" => 10],
            ["task" => "Conduct of extension activity program (1.5 pts/program, max 15)", "type" => "multiplier", "per_unit" => 1.5, "max" => 15],
            ["task" => "Student participation 10% more than previous Academic Year", "points" => 5]
        ],
        "Data Center" => [
            ["task" => "Data storage and maintenance of the institute", "points" => 5]
        ],
        "ERP Coordinator" => [
            ["task" => "Design, development, and maintenance of ERP system", "points" => 5]
        ],
        "Internship Coordinator" => [
            ["task" => "35% of all year student's completion of internship", "points" => 25],
            ["task" => "Coordinating with department level internship coordinator", "points" => 5]
        ],
        "Transport In Charge" => [
            ["task" => "Coordinating and managing transport facilities", "points" => 5]
        ]
    ],
    '1b' => [ // Part 1b: Institutional Development - FULL LIST FROM DOCUMENT
        "SIH" => [
            ["task" => "10% improvement in number of teams participation in external SIH", "points" => 10],
            ["task" => "External SIH winners (2.5 pts/team, max 10)", "type" => "multiplier", "per_unit" => 2.5, "max" => 10]
        ],
        "Skillrack or TERV or any other Training Platform coordinator" => [
            ["task" => "No. of students completing all programs in proctored test", "points" => 10],
            ["task" => "Avg No. of students completing daily challenges and coding test", "points" => 5]
        ],
        "Industrial Certified Training Coordinator" => [
            ["task" => "Providing training to the student members", "points" => 10],
            ["task" => "Providing training to the faculty members", "points" => 10]
        ],
        "IUCEE Coordinator" => [
            ["task" => "Coordinating and enrolling faculty members in IUCEE course", "points" => 10],
            ["task" => "Participation of student and faculty in IUCEE activities", "points" => 5],
            ["task" => "Conducting programs under IUCEE", "points" => 5]
        ],
        "IITM PALS EC/ICTACT" => [
            ["task" => "Runner/Winner in IITM PALS events", "points" => 15],
            ["task" => "Participation of student and faculty in IITM PALS EC activities", "points" => 5]
        ],
        "Time Table coordinator" => [
            ["task" => "Preparation of Institute Master Time table", "points" => 5],
            ["task" => "Coordinating to issue regular time table for all departments", "points" => 10],
            ["task" => "Special time table as per need", "points" => 5]
        ],
        "Common Course Coordinator" => [
            ["task" => "Unit I & II course content uploaded BEFORE semester begins", "points" => 2],
            ["task" => "Unit III & IV course content uploaded on last day of IAT-I", "points" => 2],
            ["task" => "Unit V course content uploaded on last day of IAT-II", "points" => 1],
            ["task" => "Unit I & II video lectures uploaded BEFORE semester", "points" => 2],
            ["task" => "Unit III & IV video lectures uploaded on last day of FIAT", "points" => 2],
            ["task" => "Unit V video lectures uploaded on last day of SIAT", "points" => 1]
        ],
        "UHV" => [
            ["task" => "More than 10 faculty completed UHV 1", "points" => 5],
            ["task" => "More than 10 faculty completed UHV 2", "points" => 5],
            ["task" => "One FDP/Conference/Workshop attended", "points" => 5],
            ["task" => "One FDP/Conference/Workshop organized", "points" => 5]
        ],
        "CoE Lab" => [
            ["task" => "Seminars/Webinars organized by all the CoE Lab", "points" => 5],
            ["task" => "Tangible outcome generation from all the CoE", "points" => 10],
            ["task" => "100% students got placement through all CoE", "points" => 5],
            ["task" => "90% students got placement through all CoE", "points" => 4],
            ["task" => "85% students got placement through all CoE", "points" => 3]
        ],
        "ISO DMR" => [
            ["task" => "Internal audit and external audit completed", "points" => 5],
            ["task" => "Steps taken to improve the audit findings", "points" => 5],
            ["task" => "Detailed report submitted after inspection to Principal", "points" => 5],
            ["task" => "Non-conformity of 10% less than previous year", "points" => 5]
        ],
        "Website" => [
            ["task" => "Updated as on date (Department and Institution activities)", "points" => 5]
        ],
        "UBA Coordinator" => [
            ["task" => "5 ISR activities per semester", "points" => 10],
            ["task" => "No. of Technology development projects completed (2 pts each, max 10)", "type" => "multiplier", "per_unit" => 2, "max" => 10]
        ],
        "Assistant Warden" => [
            ["task" => "Daily attendance maintenance of the allotted year", "points" => 10],
            ["task" => "Hostel study hour monitoring", "points" => 5],
            ["task" => "Granting leave/permission to the allotted students", "points" => 5]
        ],
        "Contest Coordinator" => [
            ["task" => "Creating awareness about national level competition", "points" => 5],
            ["task" => "10% of student's participation in State/National level event", "points" => 5],
            ["task" => "Winners/Runners-up in State/National event (2 pts each, max 10)", "type" => "multiplier", "per_unit" => 2, "max" => 10]
        ],
        "Professional Society In charge" => [
            ["task" => "All the Chapter installation with suitable members count", "points" => 5],
            ["task" => "Review the progress of the professional societies per semester", "points" => 5],
            ["task" => "Applying for awards and best chapter award", "points" => 2],
            ["task" => "Receiving awards and best chapter award", "points" => 3]
        ],
        "YRC" => [
            ["task" => "Events conducted per semester (5 pts/event, max 20)", "type" => "multiplier", "per_unit" => 5, "max" => 20]
        ],
        "Club coordinators" => [
            ["task" => "Conducting more than 90% of the programmes set as a target", "points" => 15],
            ["task" => "Coordinating and reviewing the progress of club activities", "points" => 5]
        ],
        "College Magazine" => [
            ["task" => "Annual Magazine preparation (Institute level)", "points" => 20]
        ],
        "News letter" => [
            ["task" => "Weekly update (all the department content)", "points" => 20]
        ]
    ],
    '1c' => [ // Part 1c: Institutional Development - FULL LIST FROM DOCUMENT
        "Women Welfare Committee" => [
            ["task" => "Events conducted per semester (2.5 pts/event, max 10)", "type" => "multiplier", "per_unit" => 2.5, "max" => 10]
        ],
        "POSH Cell" => [
            ["task" => "Served as a vigilant member and addressed all complaints promptly", "points" => 5]
        ],
        "Discipline Committee" => [
            ["task" => "Served as an active member maintaining discipline", "points" => 5]
        ],
        "Complaints cum Grievance Redressal Committee" => [
            ["task" => "Conducted meetings and took necessary action for complaints", "points" => 5]
        ],
        "Internal Committee" => [
            ["task" => "Conducted meetings and took necessary action as per frequency", "points" => 5]
        ],
        "OBC/Minority/ SC ST Cell" => [
            ["task" => "Conducted meetings as per the frequency for the cell", "points" => 5]
        ],
        "Member in DAC; PAQIC; IQAC" => [
            ["task" => "Attended all meetings and provided value addition", "points" => 5]
        ]
    ],
    '2a' => [ // Part 2a: Department Level Coordinator - FULL LIST FROM DOCUMENT
        "NBA Coordinator" => [
            ["task" => "Mock Inspection Marks > 750", "points" => 25],
            ["task" => "Mock Inspection Marks 726 to 750", "points" => 15],
            ["task" => "Mock Inspection Marks 701 to 725", "points" => 10],
            ["task" => "Mock Inspection Marks 676 to 700", "points" => 5]
        ],
        "NAAC Criteria Member" => [
            ["task" => "Consolidation and submission of Data to the coordinator", "points" => 5]
        ],
        "NIRF Criteria Member" => [
            ["task" => "Submitting the NIRF data as per the template", "points" => 15],
            ["task" => "Forecast the trend and propose the target to obtain the NIRF Ranking", "points" => 5]
        ],
        "ISO Coordinator" => [
            ["task" => "Mock inspection to each and every department per year", "points" => 10],
            ["task" => "Non-conformity of 10% less than previous year", "points" => 5]
        ],
        "Academic Coordinator" => [
            ["task" => "Maintaining and updation of all academic activities as per schedule", "points" => 5]
        ],
        "Research Cell Coordinator" => [
            ["task" => "Target (50% - 80%) achieved in Publications, Patents, etc.", "points" => 5],
            ["task" => "Target (80% - 100%) achieved in Publications, Patents, etc.", "points" => 6]
        ],
        "Admission Coordinator" => [
            ["task" => "Coordinating faculty/staff in admission promotional activities", "points" => 15],
            ["task" => "More than 95% admission in the department", "points" => 10]
        ],
        "Exam cell coordinator" => [
            ["task" => "Conduct of internal assessment exams & timely mark upload", "points" => 15],
            ["task" => "Maintaining question paper quality check & Answer Script evaluation", "points" => 10]
        ],
        "Co-Curricular coordinator" => [
            ["task" => "Coordinating societies & conducting more than 90% of programmes", "points" => 15],
            ["task" => "Awards received by the professional society (1 pt/award, max 5)", "type" => "multiplier", "per_unit" => 1, "max" => 5],
            ["task" => "Awards received by the student/faculty member (Max 5 points)", "points" => 5]
        ],
        "Extracurricular coordinator" => [
            ["task" => "More than 10% student participation in house matches", "points" => 10],
            ["task" => "National level participation representation from the department", "points" => 5],
            ["task" => "State level participation representation from the department", "points" => 3],
            ["task" => "Team event awards received by students/faculty (Max 4 points)", "points" => 4],
            ["task" => "Individual awards received (0.5 pt/individual, max 3)", "type" => "multiplier", "per_unit" => 0.5, "max" => 3]
        ],
        "Training and Placement Coordinator" => [
            ["task" => "90% placement percentage", "points" => 5],
            ["task" => "Placed students count (>10 LPA) is 10% > previous year", "points" => 5],
            ["task" => "Higher salary package (> 6 LPA) percentage", "points" => 5],
            ["task" => "Percentage placement in core companies", "points" => 5],
            ["task" => "Average salary achievement", "points" => 2],
            ["task" => "Placement through corporate contest", "points" => 3]
        ],
        "EDC" => [
            ["task" => "Conducting awareness programme about entrepreneurship", "points" => 15],
            ["task" => "Generation of 1 entrepreneur per year", "points" => 10]
        ],
        "MSME" => [
            ["task" => "Coordinating idea submission in the portal", "points" => 15],
            ["task" => "Organizing the success story event for the freshers", "points" => 10]
        ],
        "IIC" => [
            ["task" => "Organizing the department level programmes in innovation theme", "points" => 5]
        ],
        "IIIC" => [
            ["task" => "100% MoUs are functional", "points" => 25],
            ["task" => "80 - 90% MoUs are functional", "points" => 15],
            ["task" => "Less than 80% MoUs are functional", "points" => 10]
        ],
        "Online Course Coordinator" => [
            ["task" => ">50% of dept strength completed NPTEL/Coursera", "points" => 25],
            ["task" => "30% to 50% of dept strength completed NPTEL/Coursera", "points" => 15],
            ["task" => "10% to 30% of dept strength completed NPTEL/Coursera", "points" => 10]
        ],
        "Career Guidance Cell" => [
            ["task" => "Number of events organized more than three per semester", "points" => 10],
            ["task" => "90% of eligible students got admission in India & Abroad", "points" => 8],
            ["task" => "10% of eligible students obtained score in GATE", "points" => 7]
        ],
        "Alumni Association" => [
            ["task" => "Alumni Interaction (90% completion of the scheduled events)", "points" => 20],
            ["task" => "2 Alumni from each dept contributing to college", "points" => 5]
        ],
        "Internship Coordinator" => [
            ["task" => "35% of all year student's completion of internship", "points" => 20],
            ["task" => "Periodically review the status of internship completion", "points" => 5]
        ],
        "Class Advisor/Class Committee Chairperson" => [
            ["task" => "Fulfilled all duties (monitoring, PTA, etc.) as per University norms", "points" => 10]
        ],
        "Domain coordinator" => [
            ["task" => "Curriculum Gap identification and communication to Anna University", "points" => 2],
            ["task" => "CO target setting, Course Plan and Course assessment plan", "points" => 5],
            ["task" => "Conduct of meeting with domain course handling faculty", "points" => 3]
        ],
        "Lab in charge" => [
            ["task" => "Served as Lab in charge for the semester", "points" => 5]
        ],
        "DRM coordinator" => [
            ["task" => "Served as DRM coordinator for the semester", "points" => 5]
        ],
        "Naan Mudhalvan Coordinator" => [
            ["task" => "Served as Naan Mudhalvan coordinator", "points" => 5]
        ],
        "Course Committee Chair Person" => [
            ["task" => "Served as Course Committee Chair Person", "points" => 5]
        ]
    ],
    '2b' => [ // Part 2b: Department Coordinator - FULLY UPDATED LIST
        "SIH/SIP cell" => [
            ["task" => "More than 10% of students participating in internal SIH", "points" => 5],
            ["task" => "Receiving award/winner in SIH/SIP", "points" => 10],
            ["task" => "SIP Report and PPT submitted as per norms", "points" => 20]
        ],
        "Skillrack or TERV" => [
            ["task" => "No. of students completing programs in proctored test", "points" => 7.5],
            ["task" => "Avg No. of students completing daily challenges & coding test", "points" => 5]
        ],
        "IUCEE Member" => [
            ["task" => "Participation of student and faculty in IUCEE activities", "points" => 10],
            ["task" => "Conducting programs under IUCEE", "points" => 10]
        ],
        "IITM PALS EC/ICTACT" => [
            ["task" => "Runner/Winner in IITM PALS events", "points" => 15],
            ["task" => "Participation of student and faculty in activities", "points" => 5]
        ],
        "Time Table coordinator" => [
            ["task" => "Coordinating to issue regular time table", "points" => 15],
            ["task" => "Special time table as per need", "points" => 5]
        ],
        "Industrial Visit coordinator" => [
            ["task" => "Coordinated industrial visits for the department", "points" => 5]
        ],
        "In Plant Training coordinator" => [
            ["task" => "Coordinated in-plant training for students", "points" => 5]
        ],
        "Faculty Participation Coordinator" => [
            ["task" => "Coordinated faculty participation in events/training", "points" => 5]
        ],
        "Budget Coordinator" => [
            ["task" => "Prepared and managed the department budget", "points" => 5]
        ],
        "stock verification coordinator" => [
            ["task" => "Completed stock verification for the department", "points" => 5]
        ],
        "Feedback coordinator" => [
            ["task" => "Managed the collection and analysis of feedback", "points" => 5]
        ],
        "Contest Coordinator" => [
            ["task" => "10% of students (dept level) participation in State/National event", "points" => 5],
            ["task" => "Winners/Runners-up in State/National event (2 pts each, max 10)", "type" => "multiplier", "per_unit" => 2, "max" => 10]
        ],
        "Association coordinator" => [
            ["task" => "Installation of the association at the beginning of odd sem", "points" => 5],
            ["task" => "Successful completion of 90% of the scheduled events", "points" => 10],
            ["task" => "Valedictory and prize distribution at the end of even sem", "points" => 5]
        ],
        "Department Magazine" => [
            ["task" => "Annual Magazine preparation (Department level)", "points" => 20]
        ],
        "News letter" => [
            ["task" => "Weekly update (department content)", "points" => 20]
        ]
    ],
    '2c' => [ // Part 2c: Department Coordinator - FULL LIST FROM DOCUMENT
        "Faculty Club Coordinator" => [
            ["task" => "Served as the Faculty Club Coordinator", "points" => 5]
        ],
        "Library Committee coordinator" => [
            ["task" => "Served as the Library Committee coordinator", "points" => 5]
        ],
        "Sports committee coordinator" => [
            ["task" => "Served as the Sports committee coordinator", "points" => 5]
        ],
        "Members in Women Welfare/POSH/Discipline/etc." => [
            ["task" => "Completion of assigned roles and responsibility by the committee", "points" => 5]
        ],
        "Anti-ragging Committee Member" => [
            ["task" => "Served as a member of the Anti-ragging committee", "points" => 5]
        ],
        "Website/Social Media" => [
            ["task" => "Managed the department's website and social media", "points" => 5]
        ]
    ],
   '3' => [ // Part 3: Resource Person / Special Lectures / etc.
        "Resource Person" => [
            ["task" => "Number of Internal Activities (3 pts each, max 15)", "type" => "multiplier", "per_unit" => 3, "max" => 15],
            ["task" => "Number of External Activities (5 pts each, max 15)", "type" => "multiplier", "per_unit" => 5, "max" => 15]
        ],
        "Reviewer" => [
            ["task" => "Number of Internal Activities (3 pts each, max 15)", "type" => "multiplier", "per_unit" => 3, "max" => 15],
            ["task" => "Number of External Activities (5 pts each, max 15)", "type" => "multiplier", "per_unit" => 5, "max" => 15]
        ],
        "Committee Member" => [
            ["task" => "Number of Internal Activities (3 pts each, max 15)", "type" => "multiplier", "per_unit" => 3, "max" => 15],
            ["task" => "Number of External Activities (5 pts each, max 15)", "type" => "multiplier", "per_unit" => 5, "max" => 15]
        ],
    ],
 '4' => [ // Part 4: Student Counselor
        "Student Counselor" => [
            // This new 'text_trigger' type will be handled by JavaScript
            ["task" => "Describe responsibilities fulfilled as Student Counselor (30 pts)", "type" => "text_trigger", "points" => 30]
        ]
    ]
    // --- END MODIFIED PART 4 ---
];

// --- BACKEND LOGIC: PROCESS FORM IF SUBMITTED ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // This entire block of code for processing the POST request remains the same.
    // It handles both new submissions and updates.
    if (!isset($_SESSION['user_id']) || !isset($_POST['faculty_id'])) {
        die("Authentication error.");
    }
    $faculty_id = $_POST['faculty_id'];
    $sub_section_scores = ['1a' => 0, '1b' => 0, '1c' => 0, '2a' => 0, '2b' => 0, '2c' => 0, '3' => 0, '4' => 0];
   function handle_upload($section_key, $index, $task_name, $upload_dir, $old_proof_path = null)
    {
        if (isset($_FILES['proofs']['name'][$section_key][$index][$task_name]) && $_FILES['proofs']['error'][$section_key][$index][$task_name] == 0) {
            $tmp_name = $_FILES['proofs']['tmp_name'][$section_key][$index][$task_name];
            $file_ext = pathinfo($_FILES['proofs']['name'][$section_key][$index][$task_name], PATHINFO_EXTENSION);
            $safe_filename = "proof_" . $section_key . "_" . $index . "_" . preg_replace('/[^a-zA-Z0-9_-]/', '_', $task_name) . "_" . time() . "." . $file_ext;
            $destination = $upload_dir . $safe_filename;
            if (move_uploaded_file($tmp_name, $destination)) {
                return $destination;
            }
        }
       return $old_proof_path;
    }
    $conn->begin_transaction();
    try {
        $academic_year = "2025-2026";
        $summary_id = $_POST['summary_id'] ?? null;
        if ($summary_id) {
            $stmt_delete_details = $conn->prepare("DELETE FROM part_c_details WHERE summary_id = ?");
            $stmt_delete_details->bind_param("i", $summary_id);
            $stmt_delete_details->execute();
            $stmt_delete_details->close();
        } else {
            $stmt_summary = $conn->prepare("INSERT INTO part_c_summary (faculty_id, academic_year) VALUES (?, ?)");
            $stmt_summary->bind_param("ss", $faculty_id, $academic_year);
            $stmt_summary->execute();
            $summary_id = $conn->insert_id;
            $stmt_summary->close();
        }
        $upload_dir = "uploads/part_c/" . $faculty_id . "/";
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0777, true)) {
                throw new Exception("Failed to create upload directory.");
            }
        }
    $stmt_details = $conn->prepare("INSERT INTO part_c_details (summary_id, part_section, position_held, period_from, period_to, responsibility, task_claimed, points_claimed, proof_path, task_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($data as $section_key => $coordinators) {
            if (isset($_POST['position'][$section_key])) {
                foreach ($_POST['position'][$section_key] as $index => $position) {
                    if (empty($position))
                        continue;
                    $period_from = !empty($_POST['period_from'][$section_key][$index]) ? $_POST['period_from'][$section_key][$index] : null;
                    $period_to = !empty($_POST['period_to'][$section_key][$index]) ? $_POST['period_to'][$section_key][$index] : null;
                    $responsibility = !empty($_POST['responsibility'][$section_key][$index]) ? $_POST['responsibility'][$section_key][$index] : null;
                    if (isset($_POST['tasks'][$section_key][$index])) {
                        foreach ($_POST['tasks'][$section_key][$index] as $task_name => $points) {
    $points_claimed = (float) $points;
    $sub_section_scores[$section_key] += $points_claimed;

    // Get the description text (will be null for non-text tasks)
   // Get the description text (will be null for non-text tasks)
$task_description = $_POST['tasks_text_description'][$section_key][$index][$task_name] ?? null; 

// Get the old proof path from the hidden input
$old_proof = $_POST['old_proofs'][$section_key][$index][$task_name] ?? null;

$proof_path = handle_upload($section_key, $index, $task_name, $upload_dir, $old_proof);
$stmt_details->bind_param("issssssdss", $summary_id, $section_key, $position, $period_from, $period_to, $responsibility, $task_name, $points_claimed, $proof_path, $task_description);
$stmt_details->execute();
}
                    }
                    if (isset($_POST['tasks_qty'][$section_key][$index])) {
                        foreach ($_POST['tasks_qty'][$section_key][$index] as $task_name => $quantity) {
                            if (empty($quantity) || $quantity <= 0)
                                continue;
                            $task_rules = null;
                            foreach ($coordinators[$position] as $rule) {
                                if ($rule['task'] === $task_name) {
                                    $task_rules = $rule;
                                    break;
                                }
                            }
                            if ($task_rules) {
                                $calculated_points = $quantity * (float) $task_rules['per_unit'];
                                $points_claimed = (isset($task_rules['max'])) ? min($calculated_points, (float) $task_rules['max']) : $calculated_points;
                                $sub_section_scores[$section_key] += $points_claimed;

// Get the old proof path from the hidden input
$old_proof_qty = $_POST['old_proofs'][$section_key][$index][$task_name] ?? null;

$proof_path = handle_upload($section_key, $index, $task_name, $upload_dir, $old_proof_qty);
$task_description_qty = null; // Quantity tasks don't have a description
$stmt_details->bind_param("issssssdss", $summary_id, $section_key, $position, $period_from, $period_to, $responsibility, $task_name, $points_claimed, $proof_path, $task_description_qty);
$stmt_details->execute();
                            }
                        }
                    }
                }
            }
        }
        $stmt_details->close();
        $total_score_part1 = $sub_section_scores['1a'] + $sub_section_scores['1b'] + $sub_section_scores['1c'];
        $total_score_part2 = $sub_section_scores['2a'] + $sub_section_scores['2b'] + $sub_section_scores['2c'];
        $capped_part1 = min($total_score_part1, 30);
        $capped_part2 = min($total_score_part2, 25);
        $capped_part3 = min($sub_section_scores['3'], 15);
        $capped_part4 = min($sub_section_scores['4'], 30);
        $final_score = $capped_part1 + $capped_part2 + $capped_part3 + $capped_part4;
        $stmt_update_summary = $conn->prepare("UPDATE part_c_summary SET score_1a = ?, score_1b = ?, score_1c = ?, score_2a = ?, score_2b = ?, score_2c = ?, score_3 = ?, score_4 = ?, final_total_score = ? WHERE id = ?");
        $stmt_update_summary->bind_param("dddddddddi", $sub_section_scores['1a'], $sub_section_scores['1b'], $sub_section_scores['1c'], $sub_section_scores['2a'], $sub_section_scores['2b'], $sub_section_scores['2c'], $sub_section_scores['3'], $sub_section_scores['4'], $final_score, $summary_id);
        $stmt_update_summary->execute();
        $stmt_update_summary->close();
        $conn->commit();
        header("Location: " . basename(__FILE__) . "?faculty_id=" . urlencode($faculty_id) . "&status=success&summary_id=" . $summary_id);
        exit();
    } catch (Exception $e) { /* Error handling... */
    }
}

// --- FRONTEND LOGIC (PAGE LOAD) ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_GET['faculty_id'] ?? $_SESSION['user_id'];
$stmt_name = $conn->prepare("SELECT name FROM faculty WHERE faculty_id = ?");
$stmt_name->bind_param("s", $user_id);
$stmt_name->execute();
$faculty_name = $stmt_name->get_result()->fetch_assoc()['name'] ?? 'Unknown Faculty';
$stmt_name->close();

$summary_id_to_load = $_GET['summary_id'] ?? null;
$is_editable = isset($_GET['mode']) && $summary_id_to_load && $_GET['mode'] === 'edit';
$is_new_submission = isset($_GET['mode']) && $_GET['mode'] === 'new';

$latest_scores = null;
$submitted_details = [];

if (!$summary_id_to_load && !$is_new_submission) {
    $stmt_latest_summary = $conn->prepare("SELECT id FROM part_c_summary WHERE faculty_id = ? ORDER BY submission_date DESC LIMIT 1");
    $stmt_latest_summary->bind_param("s", $user_id);
    $stmt_latest_summary->execute();
    $result_latest = $stmt_latest_summary->get_result();
    if ($result_latest->num_rows > 0) {
        $summary_id_to_load = $result_latest->fetch_assoc()['id'];
        header("Location: " . basename(__FILE__) . "?faculty_id=" . urlencode($user_id) . "&summary_id=" . $summary_id_to_load);
        exit();
    } else {
        header("Location: " . basename(__FILE__) . "?faculty_id=" . urlencode($user_id) . "&mode=new");
        exit();
    }
    $stmt_latest_summary->close();
}

if ($summary_id_to_load) {
    // This part remains the same, fetching summary and details
    $stmt_summary_data = $conn->prepare("SELECT * FROM part_c_summary WHERE id = ? AND faculty_id = ?");
    $stmt_summary_data->bind_param("is", $summary_id_to_load, $user_id);
    $stmt_summary_data->execute();
    $result_summary_data = $stmt_summary_data->get_result();
    if ($result_summary_data->num_rows > 0) {
        $latest_scores = $result_summary_data->fetch_assoc();
    }
    $stmt_summary_data->close();

    $stmt_details = $conn->prepare("SELECT * FROM part_c_details WHERE summary_id = ? ORDER BY id ASC");
    $stmt_details->bind_param("i", $summary_id_to_load);
    $stmt_details->execute();
    $details_result = $stmt_details->get_result();
    $grouped_details = [];
    while ($row = $details_result->fetch_assoc()) {
        $section = $row['part_section'];
        $logical_row_key = $row['position_held'] . '|' . $row['period_from'] . '|' . $row['period_to'] . '|' . $row['responsibility'];
        if (!isset($grouped_details[$section][$logical_row_key])) {
            $grouped_details[$section][$logical_row_key] = ['position_held' => $row['position_held'], 'period_from' => $row['period_from'], 'period_to' => $row['period_to'], 'responsibility' => $row['responsibility'], 'claimed_tasks' => [], 'claimed_quantities' => []];
        }
  $grouped_details[$section][$logical_row_key]['claimed_tasks'][] = [
    'name' => $row['task_claimed'],
    'description' => $row['task_description'],
    'proof' => $row['proof_path'] // Add this line
];
        if (isset($data[$section][$row['position_held']])) {
            foreach ($data[$section][$row['position_held']] as $rule) {
                if (isset($rule['type']) && $rule['type'] === 'multiplier' && $rule['task'] === $row['task_claimed']) {
                    if ($rule['per_unit'] > 0) {
                       $grouped_details[$section][$logical_row_key]['claimed_quantities'][$row['task_claimed']] = [
    'qty' => round($row['points_claimed'] / $rule['per_unit']),
    'proof' => $row['proof_path']
];
                    }
                    break;
                }
            }
        }
    }
    $submitted_details_reindexed = [];
    foreach ($grouped_details as $section => $rows) {
        $submitted_details_reindexed[$section] = array_values($rows);
    }
    $submitted_details = $submitted_details_reindexed;
    $stmt_details->close();
}
$current_page = basename(__FILE__);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Faculty Score Details - Part C</title>
   <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
            color: #333;
        }

        .main-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background-color: #fff;
            padding: 20px;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
        }

        .sidebar a {
            display: block;
            padding: 15px;
            text-decoration: none;
            color: #555;
            font-weight: bold;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .sidebar a.active {
            background-color: #007bff;
            color: #fff;
        }

        .content-area {
            margin-left: 290px;
            flex-grow: 1;
            padding: 20px 40px;
        }

        h1,
        h2 {
            text-align: center;
            color: #222;
            margin-bottom: 15px;
        }

        h3 {
            text-align: left;
        }

        .card {
            background-color: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .logout-container {
            position: fixed;
            top: 10px;
            right: 20px;
            z-index: 1001;
        }

        .logout-container button {
            background-color: #dc3545;
            color: white;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .fpa-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .fpa-table th,
        .fpa-table td {
            border: 1px solid #ccc;
            padding: 12px;
            text-align: left;
            vertical-align: top;
        }

        /* --- THIS IS THE CORRECTED STYLE --- */
        .fpa-table th {
            background-color: #007bff; /* Blue background */
            color: #fff; /* White text */
            font-weight: bold;
        }
        /* --- END OF CORRECTION --- */

        .fpa-table input[type="date"],
        .fpa-table select,
        .fpa-table textarea {
            width: 95%;
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #ccc;
        }

        .activities-container,
        .activities-readonly {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .activity-item {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: start;
            gap: 15px;
        }

        .activity-control {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .activity-control label {
            margin: 0;
            white-space: normal;
        }

        .activity-control input[type="checkbox"] {
            flex-shrink: 0;
            margin-top: 2px;
        }

        .activity-proof {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
            justify-content: flex-end;
        }

        .activities-readonly ul {
            margin: 0;
            padding-left: 20px;
            list-style-type: none;
        }

        .activities-readonly li {
            margin-bottom: 5px;
        }

        .qty-input-group {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .qty-input-group input[type="number"] {
            width: 60px;
            text-align: center;
        }

        .add-row-btn,
        .submit-btn,
        .remove-row-btn,
        .edit-btn,
        .new-submission-btn {
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .add-row-btn {
            background-color: #28a745;
        }

        .remove-row-btn {
            background-color: #dc3545;
        }

        .submit-btn {
            background-color: #007bff;
        }

        .edit-btn {
            background-color: #18bb4cff;
            color: #fafafaff;
        }

        .new-submission-btn {
            background-color: #17a2b8;
        }

        .status-msg {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            text-align: center;
            font-weight: bold;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .button-group {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .subtotal-display {
            text-align: right;
            font-size: 1.1em;
            font-weight: bold;
            padding: 10px;
            background-color: #e9ecef;
            border-radius: 5px;
            margin-top: 5px;
        }

        /* --- CSS FOR FOUR-COLUMN SCORECARD --- */
        .scorecard-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .scorecard-table th {
            background-color: #007bff;
            color: white;
            padding: 12px;
            text-align: left;
        }

        .scorecard-table th.score-col,
        .scorecard-table th:first-child {
            text-align: center;
        }

        .scorecard-table td {
            padding: 12px;
            border: 1px solid #ddd;
        }

        
        .main-row td {
            font-weight: bold;
            color: #333;
            background-color: #f2f2f2;
        }

        .sub-row td {
            font-weight: normal;
            color: #555;
        }

        .sub-row td:nth-child(2) {
            padding-left: 30px;
            /* Indents sub-part details */
        }

        .score-col {
            text-align: center;
            width: 15%;
        }

        .scorecard-table td:first-child {
            text-align: center;
            width: 8%;
        }

        .total-row td {
            font-size: 1.2em;
            font-weight: bold;
            background-color: #e9ecef;
        }
    </style>
</head>

<body>
    <div class="logout-container">
        <form action="logout.php" method="post" style="margin:0;"><button type="submit">Logout</button></form>
    </div>
    <div class="main-container">
        <div class="sidebar">
            <a href="displayfaculy.php">Part A</a>
            <a href="displayfacultypartb.php">Part B</a>
            <a href="displayfacultypartc.php" class="active">Part C</a>
        </div>
        <div class="content-area">
            <h1>Welcome, <?php echo htmlspecialchars($faculty_name); ?>!</h1>
            <h2>Part C: Institutional Development and Academic Leadership</h2>

            <div style="display: flex; justify-content: flex-end; align-items:center; gap: 10px; margin-bottom: 20px;">
                <?php if ($summary_id_to_load && !$is_editable): ?>
                    <button type="button" class="edit-btn"
                        onclick="switchToEditMode('<?= htmlspecialchars($summary_id_to_load) ?>')">Edit This
                        Submission</button>
                <?php endif; ?>
            </div>



            <form id="part-c-form"
                action="<?php echo htmlspecialchars($current_page); ?>?faculty_id=<?= urlencode($user_id) ?>"
                method="post" enctype="multipart/form-data">
                <input type="hidden" name="summary_id" id="summary_id_hidden"
                    value="<?= htmlspecialchars($is_editable ? $summary_id_to_load : '') ?>">
                <input type="hidden" name="faculty_id" value="<?php echo htmlspecialchars($user_id); ?>">

                <?php
                function render_section($title, $sectionId, $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission)
                {
                    global $summary_id_to_load; // Make sure to bring this in scope
                    echo "<div class='card'>";
                    echo "<h3>{$title}</h3>";
                    echo "<table class='fpa-table'><thead><tr><th>S.No</th><th>Position</th><th>Period</th><th>Responsibility</th><th>Activities</th></tr></thead><tbody id='table-body-{$sectionId}'>";

                    if ($is_editable) {
                        // Editable mode is handled entirely by JavaScript
                    } elseif (!empty($submitted_details[$sectionId])) {
                        $sl_no = 1;
                        foreach ($submitted_details[$sectionId] as $row_data) {
                            echo "<tr class='coordinator-row'>";
                            echo "<td class='sl-no'>{$sl_no}</td>";
                            // READ-ONLY MODE
                            echo "<td>" . htmlspecialchars($row_data['position_held']) . "</td>";
                            echo "<td>" . htmlspecialchars(date("d-m-Y", strtotime($row_data['period_from']))) . " to " . htmlspecialchars(date("d-m-Y", strtotime($row_data['period_to']))) . "</td>";
                            echo "<td>" . nl2br(htmlspecialchars($row_data['responsibility'])) . "</td>";
                            echo "<td class='activities-readonly'><ul>";
                           foreach ($row_data['claimed_tasks'] as $task_data) {
    $claimed_task = $task_data['name'];
    $task_description = $task_data['description'];

    $qtyText = '';
    if (isset($row_data['claimed_quantities'][$claimed_task])) {
       $qtyText = " (Qty: " . round($row_data['claimed_quantities'][$claimed_task]['qty']) . ")";
    }

    // If a description exists, show it WITH the checkmark.
    // Otherwise, show the default task name.
    if (!empty($task_description)) {
        echo "<li>✅ " . nl2br(htmlspecialchars($task_description)) . "</li>";
    } else {
        echo "<li>✅ " . htmlspecialchars($claimed_task) . $qtyText . "</li>";
    }
}
                            echo "</ul></td>";
                            echo "</tr>";
                            $sl_no++;
                        }
                    }

                    echo "</tbody></table>";
                    if ($is_editable || $is_new_submission) {
                        echo "<div class='button-group'><button type='button' class='add-row-btn' onclick='addRow(\"{$sectionId}\")'>+ Add</button><button type='button' class='remove-row-btn' onclick='removeLastRow(\"{$sectionId}\")'>Remove Last</button></div>";
                    }
                    if (isset($latest_scores)) {
                        $score_key = 'score_' . str_replace('.', '', $sectionId);
                        echo "<div class='subtotal-display'>Last Score for {$sectionId}: " . htmlspecialchars(number_format($latest_scores[$score_key], 2)) . " Points</div>";
                    }
                    echo "</div>";
                }

                render_section('1.a) College Level - Overall Coordinator', '1a', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                render_section('1.b) Overall Coordinator', '1b', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                render_section('1.c) Overall Coordinator', '1c', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                render_section('2.a) Department Level Coordinator', '2a', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                render_section('2.b) Department Coordinator', '2b', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                render_section('2.c) Department Coordinator', '2c', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                render_section('3. Resource Person / Special Lectures / etc.', '3', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                render_section('4. Student Counselor', '4', $data, $submitted_details, $latest_scores, $is_editable, $is_new_submission);
                ?>



                <?php if ($is_editable || $is_new_submission): ?>
                    <button type="submit" class="submit-btn"
                        style="width:100%; padding:15px; font-size: 18px; margin-top:10px;">Submit / Update Part C
                        Score</button>
                <?php endif; ?>
            </form>
            <?php if (isset($latest_scores)): ?>
                <div class="card">
                    <h3>Scorecard</h3>
                    <table class="scorecard-table">
                        <thead>
                            <tr>
                                <th>S. No</th>
                                <th>Details</th>
                                <th class="score-col">Points Obtained</th>
                                <th class="score-col">Total Points</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="main-row">
                                <td>1</td>
                                <td>Institutional Development (Max. 30)</td>
                                <td></td>
                                <td class="score-col">
                                    <?php
                                    $part1_total = $latest_scores['score_1a'] + $latest_scores['score_1b'] + $latest_scores['score_1c'];
                                    echo number_format(min($part1_total, 30), 2);
                                    ?>
                                </td>
                            </tr>
                            <tr class="sub-row">
                                <td></td>
                                <td>a) College Level (1.a)</td>
                                <td class="score-col"><?= number_format($latest_scores['score_1a'], 2) ?></td>
                                <td></td>
                            </tr>
                            <tr class="sub-row">
                                <td></td>
                                <td>b) Overall Coordinator (1.b)</td>
                                <td class="score-col"><?= number_format($latest_scores['score_1b'], 2) ?></td>
                                <td></td>
                            </tr>
                            <tr class="sub-row">
                                <td></td>
                                <td>c) Overall Coordinator (1.c)</td>
                                <td class="score-col"><?= number_format($latest_scores['score_1c'], 2) ?></td>
                                <td></td>
                            </tr>

                            <tr class="main-row">
                                <td>2</td>
                                <td>Contribution to Department (Max. 25)</td>
                                <td></td>
                                <td class="score-col">
                                    <?php
                                    $part2_total = $latest_scores['score_2a'] + $latest_scores['score_2b'] + $latest_scores['score_2c'];
                                    echo number_format(min($part2_total, 25), 2);
                                    ?>
                                </td>
                            </tr>
                            <tr class="sub-row">
                                <td></td>
                                <td>a) Department Level Coordinator (2.a)</td>
                                <td class="score-col"><?= number_format($latest_scores['score_2a'], 2) ?></td>
                                <td></td>
                            </tr>
                            <tr class="sub-row">
                                <td></td>
                                <td>b) Department Coordinator (2.b)</td>
                                <td class="score-col"><?= number_format($latest_scores['score_2b'], 2) ?></td>
                                <td></td>
                            </tr>
                            <tr class="sub-row">
                                <td></td>
                                <td>c) Department Coordinator (2.c)</td>
                                <td class="score-col"><?= number_format($latest_scores['score_2c'], 2) ?></td>
                                <td></td>
                            </tr>
                            <tr class="main-row">
                                <td>3</td>
                                <td>Resource Person / Special Lectures (Max. 15)</td>
                                <td></td>
                                <td class="score-col"><?= number_format(min($latest_scores['score_3'], 15), 2) ?></td>
                            </tr>
                            <tr class="main-row">
                                <td>4</td>
                                <td>Student Counselor (Max. 30)</td>
                                <td></td>
                                <td class="score-col"><?= number_format(min($latest_scores['score_4'], 30), 2) ?></td>
                            </tr>
                            <tr class="total-row">
                                <td colspan="3" style="text-align: right;">FINAL TOTAL (OUT OF 100)</td>
                                <td class="score-col"><?= number_format($latest_scores['final_total_score'], 2) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script>
        const coordinatorData = <?php echo json_encode($data); ?>;
        const isEditable = <?php echo json_encode($is_editable); ?>;
        const isNewSubmission = <?php echo json_encode($is_new_submission); ?>;
        const submittedData = <?php echo json_encode($submitted_details); ?>;

        function addRow(sectionId) {
            const tableBody = document.getElementById('table-body-' + sectionId);
            const newRow = document.createElement('tr');
            newRow.className = 'coordinator-row';

            let optionsHtml = '<option value="">-- Select --</option>';
            if (coordinatorData[sectionId]) {
                for (const role in coordinatorData[sectionId]) {
                    optionsHtml += `<option value="${role}">${role}</option>`;
                }
            }

            newRow.innerHTML = `
                <td class="sl-no"></td>
                <td><select name="position[${sectionId}][]" class="position-select">${optionsHtml}</select></td>
                <td><input type="date" name="period_from[${sectionId}][]"><input type="date" name="period_to[${sectionId}][]" style="margin-top:5px;"></td>
                <td><textarea name="responsibility[${sectionId}][]" placeholder="Briefly describe..."></textarea></td>
                <td class="activities-container"><p><i>Select a position...</i></p></td>
            `;
            tableBody.appendChild(newRow);
            updateSerialNumbers(tableBody);
        }

        function removeLastRow(sectionId) {
            const tableBody = document.getElementById('table-body-' + sectionId);
            if (tableBody.rows.length > 0) {
                tableBody.deleteRow(-1);
                updateSerialNumbers(tableBody);
            }
        }

        function updateSerialNumbers(tableBody) {
            tableBody.querySelectorAll('.coordinator-row').forEach((row, index) => {
                row.querySelector('.sl-no').textContent = index + 1;
            });
        }

       function updateActivities(selectElement, claimedTasks = [], claimedQuantities = {}) {
        const row = selectElement.closest('tr');
        const activitiesCell = row.querySelector('.activities-container');
        const sectionId = row.closest('tbody').id.split('-')[2];
        
        // Get the unique row index for the form names
        const rowIndex = Array.from(row.closest('tbody').children).indexOf(row);
        
        // When a position is selected, make other fields required
        const isPositionSelected = selectElement.value !== "";
        row.querySelectorAll('input[type="date"], textarea').forEach(el => el.required = isPositionSelected);
        // Also require the 'from' date
        row.querySelector('input[name^="period_from"]').required = isPositionSelected;


        activitiesCell.innerHTML = ''; // Clear previous content

        const selectedPosition = selectElement.value;
        if (selectedPosition && coordinatorData[sectionId] && coordinatorData[sectionId][selectedPosition]) {
            const tasks = coordinatorData[sectionId][selectedPosition];
            
            tasks.forEach((task, taskIndex) => {
                const activityItem = document.createElement('div');
                activityItem.className = 'activity-item';
                let inputControlHtml = '';
                const taskId = `task_${sectionId}_${rowIndex}_${taskIndex}`;

                // --- START OF CORRECTED PROOF LOGIC ---
                let proofPath = '';
                let claimedTaskData = null; // Store this for later

                if (task.hasOwnProperty('type') && task.type === 'multiplier') {
                    // For "multiplier" tasks, check if it exists in claimedQuantities
                    if (claimedQuantities[task.task]) {
                        proofPath = claimedQuantities[task.task].proof || ''; 
                    }
                } else {
                    // For "checkbox" and "text" tasks, find it in the claimedTasks array
                    claimedTaskData = claimedTasks.find(claimed => claimed.name === task.task);
                    if (claimedTaskData) {
                        proofPath = claimedTaskData.proof || ''; 
                    }
                }
                
                // Now, we create the "View" link and the hidden input
                const proofDisplay = proofPath ? `<a href="${proofPath}" target="_blank">View</a>` : 'None';
                const oldProofInput = `<input type="hidden" name="old_proofs[${sectionId}][${rowIndex}][${task.task}]" value="${proofPath}">`;
                // --- END OF CORRECTED PROOF LOGIC ---


                if (task.hasOwnProperty('type') && task.type === 'multiplier') {
                    // Handle quantity input
                    // Safely get the qtyValue
                    const qtyValue = (claimedQuantities[task.task]) ? Math.round(claimedQuantities[task.task].qty) : '';
                    
                    inputControlHtml = `
                        <div class="activity-control">
                            <label for="${taskId}">${task.task}</label>
                            <div class="qty-input-group">
                                <input type="number" name="tasks_qty[${sectionId}][${rowIndex}][${task.task}]" value="${qtyValue}" min="0" placeholder="Qty" id="${taskId}" class="qty-input">
                            </div>
                        </div>`;
                
                } else if (task.hasOwnProperty('type') && task.type === 'text_trigger') {
                    
                    // Handle text trigger (Student Counselor)
                    // We already found 'claimedTaskData' in the proof logic
                    const isClaimed = !!claimedTaskData; // true if found, false if not
                    const hiddenValue = isClaimed ? task.points : '0';
                    const textValue = isClaimed ? (claimedTaskData.description || '') : ''; // Use the saved description

                    inputControlHtml = `
                        <div class="activity-control" style="flex-direction: column; align-items: stretch; width: 100%;">
                            <label for="${taskId}">${task.task}</label>
                            <textarea id="${taskId}"
                                        name="tasks_text_description[${sectionId}][${rowIndex}][${task.task}]"
                                        placeholder="Describe activities here..."
                                        oninput="this.nextElementSibling.value = this.value.trim() !== '' ? '${task.points}' : '0';"
                                        style="width: 95%; min-height: 60px; margin-top: 5px; padding: 8px;">${textValue}</textarea>
                            <input type="hidden"
                                    name="tasks[${sectionId}][${rowIndex}][${task.task}]"
                                    value="${hiddenValue}">
                        </div>`;

                } else {
                    // Handle checkbox
                    // We already found 'claimedTaskData' in the proof logic
                    const checked = !!claimedTaskData ? 'checked' : '';
                    inputControlHtml = `
                        <div class="activity-control">
                            <input type="checkbox" name="tasks[${sectionId}][${rowIndex}][${task.task}]" value="${task.points}" id="${taskId}" ${checked}>
                            <label for="${taskId}">${task.task} (${task.points} pts)</label>
                        </div>`;
                }

                activityItem.innerHTML = `
                    ${inputControlHtml}
                    <div class="activity-proof">
                        <label>Proof:</label>
                        (Current: ${proofDisplay})
                        <input type="file" name="proofs[${sectionId}][${rowIndex}][${task.task}]">
                        ${oldProofInput}
                    </div>
                `;
                activitiesCell.appendChild(activityItem);
            });
        } else {
            activitiesCell.innerHTML = '<p><i>Select a position to see activities.</i></p>';
        }
    }

        function switchToEditMode(summaryId) {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('summary_id', summaryId);
            currentUrl.searchParams.set('mode', 'edit');
            window.location.href = currentUrl.toString();
        }

        function startNewSubmission() {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.delete('summary_id');
            currentUrl.searchParams.delete('status');
            currentUrl.searchParams.set('mode', 'new');
            window.location.href = currentUrl.toString();
        }

        document.getElementById('part-c-form').addEventListener('change', function (e) {
            if (e.target.classList.contains('position-select')) {
                updateActivities(e.target);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            if (isEditable) {
                if (Object.keys(submittedData).length > 0) {
                    for (const sectionId in coordinatorData) { // Loop through all possible sections
                        if (coordinatorData.hasOwnProperty(sectionId)) {
                            document.getElementById('table-body-' + sectionId).innerHTML = ''; // Clear readonly rows
                            if (submittedData.hasOwnProperty(sectionId)) {
                                submittedData[sectionId].forEach(rowData => {
                                   addRowAndPopulate(sectionId, rowData);
                                });
                            }
                        }
                    }
                } else {
                    ['1a', '1b', '1c', '2a', '2b', '2c', '3', '4'].forEach(id => addRow(id));
                }
            } else if (isNewSubmission) {
                ['1a', '1b', '1c', '2a', '2b', '2c', '3', '4'].forEach(id => addRow(id));
            }
        });

        function addRowAndPopulate(sectionId, rowData) {
            const tableBody = document.getElementById('table-body-' + sectionId);
            const newRow = document.createElement('tr');
            newRow.className = 'coordinator-row';

            let optionsHtml = '<option value="">-- Select --</option>';
            let selectedPosition = rowData ? rowData.position_held : '';

            if (coordinatorData[sectionId]) {
                for (const role in coordinatorData[sectionId]) {
                    const selected = (role === selectedPosition) ? 'selected' : '';
                    optionsHtml += `<option value="${role}" ${selected}>${role}</option>`;
                }
            }

            newRow.innerHTML = `
                <td class="sl-no"></td>
                <td><select name="position[${sectionId}][]" class="position-select">${optionsHtml}</select></td>
                <td><input type="date" name="period_from[${sectionId}][]" value="${rowData ? rowData.period_from : ''}" required>
                    <input type="date" name="period_to[${sectionId}][]" value="${rowData ? rowData.period_to : ''}" style="margin-top:5px;" required></td>
                <td><textarea name="responsibility[${sectionId}][]" placeholder="Briefly describe..." required>${rowData ? rowData.responsibility : ''}</textarea></td>
                <td class="activities-container"><p><i>Loading activities...</i></p></td>
            `;
            tableBody.appendChild(newRow);
            updateSerialNumbers(tableBody);

            const selectElement = newRow.querySelector('.position-select');
            updateActivities(selectElement, rowData.claimed_tasks, rowData.claimed_quantities);
        }

    </script>
</body>

</html>