# PGMS Use Case Diagram

```mermaid
flowchart LR
    Visitor(("Public Visitor"))
    Parent(("Parent / Guardian"))
    Admin(("Administrator"))
    Head(("Head Teacher"))
    Teacher(("Class Teacher"))
    Office(("Front Office"))
    Bursar(("Bursar"))

    subgraph Public["Public Access"]
        P1["View announcements"]
        P2["View staff directory"]
        P3["View upcoming meetings"]
        P4["Submit feedback"]
        P5["Log in"]
    end

    subgraph ParentUC["Parent / Guardian Portal"]
        PA1["View linked children"]
        PA2["Update profile"]
        PA3["View student marks"]
        PA4["Comment on marks"]
        PA5["View appointments"]
        PA6["Respond to consent requests"]
        PA7["View/send messages"]
        PA8["View fees and balances"]
        PA9["Submit payment notice"]
    end

    subgraph Shared["Staff Workspace"]
        S1["View dashboard"]
        S2["Record attendance"]
        S3["Send and receive messages"]
        S4["Manage appointments"]
        S5["Manage meeting records"]
        S6["Publish announcements"]
        S7["Manage consent requests"]
        S8["View consent statistics"]
        S9["View audit log"]
    end

    subgraph AdminUC["Administration"]
        A1["Manage students"]
        A2["Register and archive parents"]
        A3["Manage parent accounts"]
        A4["Link parents to students"]
        A5["Manage staff accounts"]
        A6["Manage classes"]
        A7["Verify relationships"]
        A8["Update parent contacts"]
        A9["Manage fees and payments"]
    end

    subgraph TeacherUC["Class Teacher Workspace"]
        T1["View assigned class"]
        T2["View linked parents"]
        T3["Manage student marks"]
        T4["View discussion notes"]
        T5["Manage class consent responses"]
    end

    subgraph OfficeUC["Front Office"]
        O1["Register parents"]
        O2["Update parent contacts"]
        O3["Link parents to students"]
        O4["Confirm collectors"]
        O5["Verify relationships"]
    end

    subgraph BursarUC["Bursar Workspace"]
        B1["Manage fee charges"]
        B2["Record payments"]
        B3["Confirm or reject payment notices"]
        B4["Reply to finance messages"]
    end

    Visitor --> P1
    Visitor --> P2
    Visitor --> P3
    Visitor --> P4
    Visitor --> P5

    Parent --> P5
    Parent --> PA1
    Parent --> PA2
    Parent --> PA3
    Parent --> PA4
    Parent --> PA5
    Parent --> PA6
    Parent --> PA7
    Parent --> PA8
    Parent --> PA9

    Admin --> S1
    Admin --> S9
    Admin --> A1
    Admin --> A2
    Admin --> A3
    Admin --> A4
    Admin --> A5
    Admin --> A6
    Admin --> A7
    Admin --> A8
    Admin --> A9
    Admin --> S2
    Admin --> S7

    Head --> S1
    Head --> S2
    Head --> S3
    Head --> S5
    Head --> S6
    Head --> S7
    Head --> S8

    Teacher --> S1
    Teacher --> S2
    Teacher --> S3
    Teacher --> S4
    Teacher --> T1
    Teacher --> T2
    Teacher --> T3
    Teacher --> T4
    Teacher --> T5

    Office --> S1
    Office --> S4
    Office --> O1
    Office --> O2
    Office --> O3
    Office --> O4
    Office --> O5

    Bursar --> S1
    Bursar --> B1
    Bursar --> B2
    Bursar --> B3
    Bursar --> B4
```

## Role summary

| Actor | Main responsibilities |
|---|---|
| Public Visitor | View public notices, staff, and meetings; submit feedback; log in |
| Parent / Guardian | Access family and child information, marks, appointments, consents, messages, and fees |
| Administrator | Manage students, parents, accounts, staff, classes, relationships, consents, attendance, and fees |
| Head Teacher | Publish announcements, schedule meetings, manage feedback, review messages, view consents, and manage attendance |
| Class Teacher | Manage the assigned class, attendance, marks, messages, appointments, consent responses, and discussion notes |
| Front Office | Register/update parents, manage parent-student links, appointments, collectors, and relationship records |
| Bursar | Manage fee charges and payments, confirm or reject payment notices, and reply to finance messages |
