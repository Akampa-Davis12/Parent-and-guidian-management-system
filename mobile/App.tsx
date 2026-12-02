import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { Account, clearToken, readToken, request, signIn } from './src/api';

type Page =
  | 'home'
  | 'children'
  | 'announcements'
  | 'meetings'
  | 'appointments'
  | 'consents'
  | 'fees'
  | 'finance'
  | 'messages'
  | 'profile'
  | 'students'
  | 'parents'
  | 'parent-accounts'
  | 'staff-accounts'
  | 'parent-links'
  | 'staff'
  | 'classes'
  | 'attendance'
  | 'discussion-notes'
  | 'feedback'
  | 'audit';

type Row = Record<string, unknown>;
type FormField = { key: string; label: string; multiline?: boolean; optional?: boolean };
type ScreenConfig = {
  title: string;
  route: string;
  fields?: FormField[];
  columns: string[];
  submitLabel?: string;
  createCapability?: string;
  editCapability?: string;
  archiveCapability?: string;
};

const COLORS = {
  ink: '#18312d',
  muted: '#667873',
  green: '#18785f',
  greenDark: '#105943',
  pale: '#eaf5ef',
  paper: '#f5f8f5',
  line: '#dce7e0',
  white: '#ffffff',
  red: '#a63c37',
  amber: '#9b6a18',
};

const STAFF_SCREENS: Partial<Record<Page, ScreenConfig>> = {
  students: {
    title: 'Students',
    route: 'students',
    columns: ['admission_number', 'name', 'class_name', 'gender'],
    createCapability: 'students.manage',
    editCapability: 'students.manage',
    archiveCapability: 'students.manage',
    fields: [
      { key: 'first_name', label: 'First name' },
      { key: 'last_name', label: 'Last name' },
      { key: 'gender', label: 'Gender (Male/Female)', optional: true },
      { key: 'date_of_birth', label: 'Date of birth (YYYY-MM-DD)', optional: true },
      { key: 'admission_number', label: 'Admission number', optional: true },
      { key: 'class_name', label: 'Class name', optional: true },
      { key: 'class_id', label: 'Class ID', optional: true },
    ],
  },
  staff: {
    title: 'Staff directory',
    route: 'staff',
    columns: ['name', 'position', 'phone', 'email'],
    createCapability: 'staff.manage',
    fields: [
      { key: 'first_name', label: 'First name' },
      { key: 'last_name', label: 'Last name' },
      { key: 'phone', label: 'Phone', optional: true },
      { key: 'email', label: 'Email', optional: true },
      { key: 'position', label: 'Position', optional: true },
      { key: 'role', label: 'Role (Administrator / Head Teacher / Class Teacher / Front Office / Bursar)' },
      { key: 'username', label: 'Account username' },
      { key: 'password', label: 'Account password (at least 8 characters)' },
      { key: 'class_id', label: 'Class ID (required for a class teacher)', optional: true },
    ],
  },
  classes: {
    title: 'Classes',
    route: 'classes',
    columns: ['class_name', 'school_level', 'class_level', 'description'],
    createCapability: 'classes.manage',
    fields: [
      { key: 'class_name', label: 'Class name' },
      { key: 'school_level', label: 'School level (Nursery/Primary/Secondary)' },
      { key: 'class_level', label: 'Class level', optional: true },
      { key: 'description', label: 'Description', optional: true, multiline: true },
    ],
  },
  parents: {
    title: 'Parents and guardians',
    route: 'parents',
    columns: ['name', 'phone', 'email', 'preferred_channel'],
    createCapability: 'parents.register',
    editCapability: 'contacts.update',
    archiveCapability: 'parents.register',
    fields: [
      { key: 'first_name', label: 'First name' },
      { key: 'last_name', label: 'Last name' },
      { key: 'phone', label: 'Phone' },
      { key: 'alt_phone', label: 'Alternative phone', optional: true },
      { key: 'email', label: 'Email', optional: true },
      { key: 'occupation', label: 'Occupation', optional: true },
      { key: 'address', label: 'Address', optional: true },
      { key: 'preferred_channel', label: 'Preferred contact (Email / Phone / SMS / WhatsApp)', optional: true },
      { key: 'username', label: 'Portal username (optional)', optional: true },
      { key: 'password', label: 'Portal password (at least 8 characters; optional)', optional: true },
    ],
  },
  'parent-accounts': {
    title: 'Parent Accounts',
    route: 'parent-accounts',
    columns: ['username', 'status'],
  },
  'staff-accounts': {
    title: 'Staff Accounts',
    route: 'staff-accounts',
    columns: ['username', 'role', 'status', 'assigned_class'],
  },
  'parent-links': {
    title: 'Link a parent to a student',
    route: 'parent-student-links',
    columns: [],
    createCapability: 'student_links.manage',
    fields: [
      { key: 'parent_id', label: 'Parent ID' },
      { key: 'student_id', label: 'Student ID' },
      { key: 'relationship', label: 'Relationship (Parent/Guardian, Mother, Father, etc.)' },
    ],
  },
  announcements: {
    title: 'Announcements',
    route: 'announcements',
    columns: ['title', 'content', 'created_at'],
    createCapability: 'announcements.manage',
    fields: [
      { key: 'title', label: 'Title' },
      { key: 'content', label: 'Announcement', multiline: true },
      { key: 'audience', label: 'Audience (All Parents or Specific Class)', optional: true },
    ],
  },
  meetings: {
    title: 'Meetings',
    route: 'meetings',
    columns: ['title', 'meeting_date', 'location', 'notes'],
    createCapability: 'meetings.manage',
    fields: [
      { key: 'title', label: 'Title' },
      { key: 'meeting_date', label: 'Meeting date (YYYY-MM-DD)' },
      { key: 'location', label: 'Location', optional: true },
      { key: 'notes', label: 'Notes', optional: true, multiline: true },
    ],
  },
  appointments: {
    title: 'Appointments',
    route: 'appointments',
    columns: ['title', 'appointment_date', 'student_name', 'parent_name', 'notes'],
    createCapability: 'appointments.manage',
    fields: [
      { key: 'title', label: 'Title' },
      { key: 'appointment_date', label: 'Appointment date (YYYY-MM-DD)' },
      { key: 'student_id', label: 'Student ID (optional)', optional: true },
      { key: 'parent_name', label: 'Parent/guardian name', optional: true },
      { key: 'notes', label: 'Notes', optional: true, multiline: true },
    ],
  },
  consents: {
    title: 'Consents',
    route: 'consents',
    columns: ['student_name', 'activity', 'response', 'response_date'],
    createCapability: 'consents.manage',
    fields: [
      { key: 'parent_id', label: 'Parent ID' },
      { key: 'student_id', label: 'Student ID' },
      { key: 'activity', label: 'Activity / permission' },
    ],
  },
  messages: {
    title: 'Messages',
    route: 'messages',
    columns: ['thread_id', 'student_id', 'sender_type', 'body', 'created_at'],
    createCapability: 'messages.send',
    fields: [
      { key: 'thread_id', label: 'Conversation/thread ID' },
      { key: 'message', label: 'Reply', multiline: true },
    ],
  },
  'discussion-notes': {
    title: 'Discussion notes',
    route: 'discussion-notes',
    columns: ['student_id', 'note', 'created_at'],
  },
  feedback: {
    title: 'School feedback',
    route: 'feedback',
    columns: ['created_at', 'name', 'category', 'message', 'status'],
  },
  audit: {
    title: 'Audit history',
    route: 'audit',
    columns: ['created_at', 'actor_name', 'actor_role', 'action', 'entity_type', 'details'],
  },
};

function can(role: string, capability: string): boolean {
  const grants: Record<string, string[]> = {
    administrator: [
      'students.manage', 'parents.access', 'staff.manage', 'classes.manage', 'audit.view',
      'parents.register', 'consents.manage', 'appointments.manage', 'parent_accounts.manage',
      'student_links.manage', 'contacts.update', 'fees.manage', 'attendance.manage',
    ],
    head_teacher: ['announcements.manage', 'meetings.manage', 'feedback.manage', 'messages.review', 'consents.statistics', 'attendance.manage'],
    class_teacher: [
      'parents.view_class', 'messages.send', 'appointments.view_class',
      'discussion_notes.manage', 'consents.view_class', 'attendance.manage',
    ],
    front_office: ['parents.access', 'parents.register', 'appointments.manage', 'student_links.manage', 'contacts.update'],
    bursar: ['fees.manage'],
  };
  return (grants[role] ?? []).includes(capability);
}

function ToggleRow({ label, value, onChange }: { label: string; value: boolean; onChange: (value: boolean) => void }) {
  return (
    <Pressable onPress={() => onChange(!value)} style={styles.toggleRow}>
      <Text style={styles.toggleLabel}>{label}</Text>
      <View style={[styles.toggleTrack, value && styles.toggleTrackOn]}><View style={[styles.toggleThumb, value && styles.toggleThumbOn]} /></View>
    </Pressable>
  );
}

function visiblePages(account: Account): Page[] {
  if (account.type === 'parent') {
    return ['home', 'children', 'fees', 'announcements', 'meetings', 'appointments', 'consents', 'messages', 'profile', 'feedback'];
  }
  const pages: Page[] = ['home'];
  if (can(account.role, 'students.manage') || can(account.role, 'parents.view_class')) pages.push('students');
  if (can(account.role, 'parents.access') || can(account.role, 'parents.view_class')) pages.push('parents');
  if (can(account.role, 'parent_accounts.manage')) pages.push('parent-accounts');
  if (can(account.role, 'staff.manage')) pages.push('staff-accounts');
  if (can(account.role, 'student_links.manage')) pages.push('parent-links');
  if (can(account.role, 'staff.manage')) pages.push('staff');
  if (can(account.role, 'classes.manage')) pages.push('classes');
  if (can(account.role, 'attendance.manage')) pages.push('attendance');
  if (can(account.role, 'announcements.manage')) pages.push('announcements');
  if (can(account.role, 'meetings.manage')) pages.push('meetings');
  if (can(account.role, 'appointments.manage') || can(account.role, 'appointments.view_class')) pages.push('appointments');
  if (can(account.role, 'consents.manage') || can(account.role, 'consents.statistics') || can(account.role, 'consents.view_class')) pages.push('consents');
  if (can(account.role, 'messages.review') || can(account.role, 'messages.send')) pages.push('messages');
  if (can(account.role, 'discussion_notes.manage')) pages.push('discussion-notes');
  if (can(account.role, 'feedback.manage')) pages.push('feedback');
  if (can(account.role, 'fees.manage')) pages.push('finance');
  if (can(account.role, 'audit.view')) pages.push('audit');
  return pages;
}

const LABELS: Record<Page, string> = {
  home: 'Dashboard',
  children: 'My children',
  announcements: 'Announcements',
  meetings: 'Meetings',
  appointments: 'Appointments',
  consents: 'Consents',
  fees: 'Fees & balance',
  finance: 'Finance',
  messages: 'Messages',
  profile: 'My profile',
  students: 'Students',
  parents: 'Parents',
  'parent-accounts': 'Parent Accounts',
  'staff-accounts': 'Staff Accounts',
  'parent-links': 'Link parent / student',
  staff: 'Staff',
  classes: 'Classes',
  attendance: 'Attendance',
  'discussion-notes': 'Discussion notes',
  feedback: 'Feedback',
  audit: 'Audit history',
};

function fullName(row: Row): string {
  return [row.first_name, row.last_name].filter(Boolean).join(' ') || String(row.name ?? '');
}

function displayValue(value: unknown): string {
  if (value === null || value === undefined || value === '') return '—';
  if (typeof value === 'object') return JSON.stringify(value);
  return String(value);
}

function notifyUser(title: string, message: string): void {
  if (Platform.OS === 'web') {
    globalThis.alert(`${title}\n\n${message}`);
    return;
  }
  Alert.alert(title, message);
}

function confirmUser(title: string, message: string, onConfirm: () => void, confirmLabel = 'Confirm'): void {
  if (Platform.OS === 'web') {
    if (globalThis.confirm(`${title}\n\n${message}`)) onConfirm();
    return;
  }
  Alert.alert(title, message, [
    { text: 'Cancel', style: 'cancel' },
    { text: confirmLabel, onPress: onConfirm },
  ]);
}

function AppContent() {
  const [account, setAccount] = useState<Account | null>(null);
  const [page, setPage] = useState<Page>('home');
  const [booting, setBooting] = useState(true);
  const [loginType, setLoginType] = useState<'parent' | 'staff'>('parent');

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        const token = await readToken();
        if (token) {
          const user = await request<Account>('auth/me');
          if (active) setAccount(user);
        }
      } catch {
        await clearToken();
      } finally {
        if (active) setBooting(false);
      }
    })();
    return () => { active = false; };
  }, []);

  const logout = useCallback(async () => {
    try {
      await request('auth/logout', { method: 'POST' });
    } finally {
      await clearToken();
      setAccount(null);
      setPage('home');
    }
  }, []);

  if (booting) return <LoadingScreen />;
  if (!account) {
    return <LoginScreen loginType={loginType} setLoginType={setLoginType} onSignedIn={setAccount} />;
  }

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="dark-content" />
      <View style={styles.header}>
        <View style={styles.brandMark}><Text style={styles.brandMarkText}>P</Text></View>
        <View style={styles.brandCopy}>
          <Text style={styles.brandTitle}>Parent and Guardian</Text>
          <Text style={styles.brandSubtitle}>Management System</Text>
        </View>
        <Pressable onPress={() => confirmUser('Sign out', 'Sign out of PGMS?', () => { void logout(); }, 'Sign out')} style={styles.signOut}><Text style={styles.signOutText}>Exit</Text></Pressable>
      </View>
      <View style={styles.welcome}>
        <Text style={styles.welcomeName}>Hello, {account.name.split(' ')[0]}</Text>
        <Text style={styles.welcomeRole}>{account.type === 'parent' ? 'Parent / Guardian' : account.role.replaceAll('_', ' ')}</Text>
      </View>
      <ScrollView horizontal style={styles.tabBar} showsHorizontalScrollIndicator={false} contentContainerStyle={styles.tabs}>
        {visiblePages(account).map((item) => (
          <Pressable key={item} onPress={() => setPage(item)} style={[styles.tab, page === item && styles.tabSelected]}>
            <Text style={[styles.tabText, page === item && styles.tabTextSelected]}>{LABELS[item]}</Text>
          </Pressable>
        ))}
      </ScrollView>
      <Screen account={account} page={page} onNavigate={setPage} />
    </SafeAreaView>
  );
}

export default function App() {
  return (
    <SafeAreaProvider>
      <AppContent />
    </SafeAreaProvider>
  );
}

function LoadingScreen() {
  return <SafeAreaView style={[styles.safe, styles.center]}><ActivityIndicator size="large" color={COLORS.green} /></SafeAreaView>;
}

function LoginScreen({
  loginType,
  setLoginType,
  onSignedIn,
}: {
  loginType: 'parent' | 'staff';
  setLoginType: (type: 'parent' | 'staff') => void;
  onSignedIn: (account: Account) => void;
}) {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [showSchoolInfo, setShowSchoolInfo] = useState(false);

  async function submit() {
    setError('');
    setBusy(true);
    try {
      const user = await signIn(username.trim(), password, loginType);
      onSignedIn(user);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : 'Sign in failed.');
    } finally {
      setBusy(false);
    }
  }

  if (showSchoolInfo) return <PublicSchoolScreen onBack={() => setShowSchoolInfo(false)} />;

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="dark-content" />
      <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.loginWrap}>
        <ScrollView contentContainerStyle={styles.loginContent} keyboardShouldPersistTaps="handled">
          <View style={styles.loginLogo}><Text style={styles.loginLogoText}>P</Text></View>
          <Text style={styles.loginKicker}>SCHOOL COMMUNITY</Text>
          <Text style={styles.loginTitle}>Parent and Guardian{'\n'}Mgt System</Text>
          <Text style={styles.loginDescription}>Stay connected with your school, learners, and community.</Text>
          <View style={styles.loginCard}>
            <View style={styles.typeSwitch}>
              {(['parent', 'staff'] as const).map((type) => (
                <Pressable key={type} onPress={() => setLoginType(type)} style={[styles.typeOption, loginType === type && styles.typeOptionActive]}>
                  <Text style={[styles.typeText, loginType === type && styles.typeTextActive]}>{type === 'parent' ? 'Parent / Guardian' : 'School staff'}</Text>
                </Pressable>
              ))}
            </View>
            <Field label="Username" value={username} onChange={setUsername} placeholder="Your school account" />
            <Field label="Password" value={password} onChange={setPassword} placeholder="Enter password" secure />
            {error ? <Text style={styles.errorText}>{error}</Text> : null}
            <Button label={busy ? 'Signing in…' : 'Sign in securely'} onPress={() => { void submit(); }} disabled={busy || !username || !password} />
            <Text style={styles.loginFootnote}>Use your existing website account. Contact the school office if you need help signing in.</Text>
          </View>
          <Pressable onPress={() => setShowSchoolInfo(true)} style={styles.publicLink}>
            <Text style={styles.publicLinkText}>Explore school updates and contact the school</Text>
          </Pressable>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

function PublicSchoolScreen({ onBack }: { onBack: () => void }) {
  const announcements = useResource<Row[]>('announcements');
  const meetings = useResource<Row[]>('meetings');
  const classes = useResource<Row[]>('classes');
  const staff = useResource<Row[]>('staff-directory');
  const [showFeedback, setShowFeedback] = useState(false);
  const guest: Account = { id: 0, name: '', username: '', type: 'parent', role: 'parent_guardian' };

  if (showFeedback) {
    return (
      <SafeAreaView style={styles.safe}>
        <View style={styles.publicHeader}>
          <Pressable onPress={() => setShowFeedback(false)}><Text style={styles.refreshText}>‹ School information</Text></Pressable>
        </View>
        <FeedbackScreen account={guest} />
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.safe}>
      <View style={styles.publicHeader}>
        <Pressable onPress={onBack}><Text style={styles.refreshText}>‹ Back to sign in</Text></Pressable>
      </View>
      <ScrollView style={styles.content} contentContainerStyle={styles.contentInner}>
        <View style={styles.heroCard}>
          <Text style={styles.heroEyebrow}>WELCOME TO PGMS</Text>
          <Text style={styles.heroTitle}>A school community for every stage.</Text>
          <Text style={styles.heroCopy}>School notices, upcoming dates, and the people who help every learner thrive.</Text>
        </View>
        <PublicList title="Latest notices" rows={announcements.data} busy={announcements.busy} error={announcements.error} fields={['content', 'created_at']} />
        <PublicList title="Upcoming meetings" rows={meetings.data} busy={meetings.busy} error={meetings.error} fields={['meeting_date', 'location', 'notes']} />
        <PublicList title="School classes" rows={classes.data} busy={classes.busy} error={classes.error} fields={['school_level', 'class_level', 'description']} />
        <PublicList title="Meet the team" rows={staff.data} busy={staff.busy} error={staff.error} fields={['position']} />
        <Button label="Contact the school" onPress={() => setShowFeedback(true)} />
      </ScrollView>
    </SafeAreaView>
  );
}

function PublicList({ title, rows, busy, error, fields }: { title: string; rows: Row[] | null; busy: boolean; error: string; fields: string[] }) {
  return (
    <View style={styles.section}>
      <SectionTitle title={title} eyebrow="SCHOOL COMMUNITY" />
      {busy ? <ActivityIndicator color={COLORS.green} /> : error ? <ErrorCard message={error} /> : rows?.length ? rows.slice(0, 5).map((row, index) => (
        <View key={String(row.announcement_id ?? row.meeting_id ?? row.class_id ?? row.staff_id ?? index)} style={styles.dataCard}>
          <Text style={styles.cardTitle}>{displayValue(row.title ?? row.class_name ?? fullName(row))}</Text>
          {fields.map((field) => <InfoRow key={field} label={field.replaceAll('_', ' ')} value={row[field]} />)}
        </View>
      )) : !busy && !error ? <EmptyCard text="No updates to show right now." /> : null}
    </View>
  );
}

function Screen({ account, page, onNavigate }: { account: Account; page: Page; onNavigate: (page: Page) => void }) {
  if (page === 'home') return <HomeScreen account={account} onNavigate={onNavigate} />;
  if (page === 'children') return <ParentChildren />;
  if (page === 'profile') return <ParentProfile />;
  if (page === 'fees' || page === 'finance') return <FinanceScreen account={account} />;
  if (page === 'messages') return <MessagesScreen account={account} />;
  if (page === 'parent-links') return <ParentLinksScreen />;
  if (page === 'attendance') return <AttendanceScreen />;
  if (page === 'consents') return <ConsentsScreen account={account} />;
  if (page === 'feedback') return <FeedbackScreen account={account} />;
  const config = STAFF_SCREENS[page];
  if (!config) return <Text style={styles.errorText}>This screen is unavailable.</Text>;
  return <ResourceScreen account={account} config={config} />;
}

function HomeScreen({ account, onNavigate }: { account: Account; onNavigate: (page: Page) => void }) {
  const [data, setData] = useState<{ children?: Row[]; profile?: Row; summary?: { cards: Row[] } } | null>(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(true);

  useEffect(() => {
    let active = true;
    const load = async () => {
      setBusy(true);
      try {
        if (account.type === 'parent') {
          const parentData = await request<{ children: Row[]; profile: Row }>('me');
          if (active) setData(parentData);
        } else {
          const dashboard = await request<{ cards: Row[] }>('dashboard');
          if (active) setData({ summary: dashboard });
        }
        setError('');
      } catch (cause) {
        if (active) setError(cause instanceof Error ? cause.message : 'Unable to load dashboard.');
      } finally {
        if (active) setBusy(false);
      }
    };
    void load();
    return () => { active = false; };
  }, [account]);

  const shortcuts: Page[] = account.type === 'parent'
    ? ['children', 'fees', 'announcements', 'meetings', 'messages', 'consents', 'appointments', 'profile', 'feedback']
    : visiblePages(account).filter((item) => item !== 'home');

  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner}>
      <View style={styles.heroCard}>
        <Text style={styles.heroEyebrow}>{account.type === 'parent' ? 'FAMILY PORTAL' : 'STAFF WORKSPACE'}</Text>
        <Text style={styles.heroTitle}>{account.type === 'parent' ? 'Your school, in one place.' : 'Good to have you back.'}</Text>
        <Text style={styles.heroCopy}>{account.type === 'parent' ? 'Keep up with notices, meetings and your children’s school life.' : 'Open the tools available to your staff role.'}</Text>
      </View>
      {busy ? <ActivityIndicator color={COLORS.green} style={styles.loader} /> : null}
      {error ? <Text style={styles.errorText}>{error}</Text> : null}
      {account.type === 'parent' && !busy ? (
        <View style={styles.section}>
          <SectionTitle title="My learners" eyebrow="FAMILY RECORDS" />
          {data?.children?.length ? data.children.map((child) => (
            <View key={String(child.student_id)} style={styles.childCard}>
              <View style={styles.avatar}><Text style={styles.avatarText}>{String(child.first_name ?? '?').slice(0, 1).toUpperCase()}</Text></View>
              <View style={styles.childText}>
                <Text style={styles.cardTitle}>{fullName(child)}</Text>
                <Text style={styles.cardSecondary}>{displayValue(child.class_name)} · {displayValue(child.admission_number)}</Text>
              </View>
            </View>
          )) : <EmptyCard text="No children are linked yet. Please contact the school office to connect your account." />}
        </View>
      ) : null}
      {account.type === 'staff' && data?.summary?.cards ? (
        <View style={styles.section}>
          <SectionTitle title="Your overview" eyebrow="AT A GLANCE" />
          <View style={styles.shortcutGrid}>
            {data.summary.cards.map((card) => (
              <View key={String(card.label)} style={styles.statCard}>
                <Text style={styles.statValue}>{displayValue(card.value)}</Text>
                <Text style={styles.statLabel}>{displayValue(card.label)}</Text>
              </View>
            ))}
          </View>
        </View>
      ) : null}
      <View style={styles.section}>
        <SectionTitle title="Quick access" eyebrow="YOUR WORKSPACE" />
        <View style={styles.shortcutGrid}>
          {shortcuts.map((item) => (
            <Pressable key={item} style={styles.shortcut} onPress={() => onNavigate(item)}>
              <Text style={styles.shortcutArrow}>↗</Text>
              <Text style={styles.shortcutLabel}>{LABELS[item]}</Text>
              <Text style={styles.shortcutSub}>{item === 'feedback' ? 'Write to the school' : 'View and manage'}</Text>
            </Pressable>
          ))}
        </View>
      </View>
    </ScrollView>
  );
}

function ParentChildren() {
  const { data, busy, error, reload } = useResource<{ children: Row[]; profile: Row }>('me');
  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner}>
      <ScreenHeading title="My children" subtitle="View linked learners and their school records." onRefresh={reload} />
      {busy ? <ActivityIndicator color={COLORS.green} /> : error ? <ErrorCard message={error} /> : null}
      {data?.children?.length ? data.children.map((child) => (
        <View key={String(child.student_id)} style={styles.dataCard}>
          <Text style={styles.cardTitle}>{fullName(child)}</Text>
          <Text style={styles.cardSecondary}>{displayValue(child.class_name)} · Admission {displayValue(child.admission_number)}</Text>
          <View style={styles.divider} />
          <InfoRow label="Relationship" value={child.relationship} />
          <InfoRow label="Primary contact" value={Number(child.is_primary_contact) ? 'Yes' : 'No'} />
          <InfoRow label="Authorized collection" value={Number(child.can_collect) ? 'Yes' : 'No'} />
          <InfoRow label="Receives reports" value={Number(child.receives_reports) ? 'Yes' : 'No'} />
        </View>
      )) : !busy && !error ? <EmptyCard text="No children are currently linked to your account." /> : null}
    </ScrollView>
  );
}

type AttendanceData = {
  attendance_date: string;
  class_id: number;
  classes: Row[];
  students: Row[];
};

type AttendanceDraft = {
  status: string;
  remarks: string;
};

const ATTENDANCE_STATUSES = ['Present', 'Absent', 'Late', 'Excused'];

function localDateString(): string {
  const date = new Date();
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function AttendanceScreen() {
  const today = localDateString();
  const [dateInput, setDateInput] = useState(today);
  const [attendanceDate, setAttendanceDate] = useState(today);
  const [classId, setClassId] = useState('');
  const [classPickerOpen, setClassPickerOpen] = useState(false);
  const [drafts, setDrafts] = useState<Record<string, AttendanceDraft>>({});
  const [saving, setSaving] = useState(false);
  const endpoint = `attendance?attendance_date=${encodeURIComponent(attendanceDate)}${classId ? `&class_id=${encodeURIComponent(classId)}` : ''}`;
  const { data, busy, error, reload } = useResource<AttendanceData>(endpoint);

  useEffect(() => {
    if (data?.class_id && String(data.class_id) !== classId) {
      setClassId(String(data.class_id));
    }
  }, [data, classId]);

  useEffect(() => {
    if (data) {
      setDrafts(Object.fromEntries(data.students.map((student) => [
        String(student.student_id),
        {
          status: String(student.status ?? 'Present'),
          remarks: String(student.remarks ?? ''),
        },
      ])));
    }
  }, [data]);

  const selectedClass = data?.classes.find((item) => String(item.class_id) === classId);
  const classOptions = (data?.classes ?? []).map((item) => ({
    id: String(item.class_id),
    label: String(item.class_name),
    detail: '',
  }));

  async function loadDate() {
    const parsedDate = new Date(`${dateInput}T00:00:00.000Z`);
    if (!/^\d{4}-\d{2}-\d{2}$/.test(dateInput)
      || Number.isNaN(parsedDate.getTime())
      || parsedDate.toISOString().slice(0, 10) !== dateInput) {
      notifyUser('Check the date', 'Enter a real date in YYYY-MM-DD format.');
      return;
    }
    if (dateInput > today) {
      notifyUser('Check the date', 'Attendance cannot be recorded for a future date.');
      return;
    }
    setAttendanceDate(dateInput);
  }

  async function saveAttendance() {
    if (!data || !classId || !data.students.length) return;
    setSaving(true);
    try {
      await request('attendance', {
        method: 'POST',
        body: {
          class_id: Number(classId),
          attendance_date: data.attendance_date,
          records: data.students.map((student) => ({
            student_id: Number(student.student_id),
            status: drafts[String(student.student_id)]?.status ?? 'Present',
            remarks: drafts[String(student.student_id)]?.remarks ?? '',
          })),
        },
      });
      notifyUser('Attendance saved', 'Attendance records have been saved.');
      await reload();
    } catch (cause) {
      notifyUser('Unable to save attendance', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner} keyboardShouldPersistTaps="handled">
      <ScreenHeading title="Attendance" subtitle="Mark and save daily class attendance." onRefresh={() => { void reload(); }} />
      <View style={styles.formCard}>
        <Field label="Attendance date (YYYY-MM-DD)" value={dateInput} onChange={setDateInput} placeholder="YYYY-MM-DD" />
        <SelectField
          label="Class"
          value={selectedClass ? String(selectedClass.class_name) : ''}
          placeholder={busy ? 'Loading classes…' : 'Choose a class'}
          onPress={() => setClassPickerOpen(true)}
          disabled={busy || classOptions.length === 0}
        />
        <Button label="Load attendance" onPress={() => { void loadDate(); }} disabled={busy} />
      </View>
      {busy ? <ActivityIndicator color={COLORS.green} style={styles.loader} /> : null}
      {error ? <ErrorCard message={error} /> : null}
      {!busy && !error && data && !data.classes.length ? <EmptyCard text="No classes are available for this account." /> : null}
      {!busy && !error && data?.classes.length && !data.students.length ? (
        <EmptyCard text="There are no active students in this class." />
      ) : null}
      {!busy && !error && data?.students.map((student) => {
        const studentId = String(student.student_id);
        const draft = drafts[studentId] ?? { status: 'Present', remarks: '' };
        return (
          <View key={studentId} style={styles.dataCard}>
            <Text style={styles.cardTitle}>{fullName(student)}</Text>
            <Text style={styles.cardSecondary}>Admission {displayValue(student.admission_number)}</Text>
            <Text style={styles.fieldLabel}>Attendance status</Text>
            <View style={styles.attendanceStatusRow}>
              {ATTENDANCE_STATUSES.map((status) => (
                <Pressable
                  key={status}
                  accessibilityRole="button"
                  accessibilityState={{ selected: draft.status === status }}
                  onPress={() => setDrafts((old) => ({ ...old, [studentId]: { ...draft, status } }))}
                  style={[styles.attendanceStatus, draft.status === status && styles.attendanceStatusSelected]}
                >
                  <Text style={[styles.attendanceStatusText, draft.status === status && styles.attendanceStatusTextSelected]}>
                    {status}
                  </Text>
                </Pressable>
              ))}
            </View>
            <Field
              label="Remarks (optional)"
              value={draft.remarks}
              onChange={(remarks) => setDrafts((old) => ({ ...old, [studentId]: { ...draft, remarks } }))}
              placeholder="Add a note"
            />
          </View>
        );
      })}
      {!busy && !error && data?.students.length ? (
        <Button label={saving ? 'Saving…' : 'Save attendance'} onPress={() => { void saveAttendance(); }} disabled={saving} />
      ) : null}
      <OptionPicker
        visible={classPickerOpen}
        title="Choose class"
        options={classOptions}
        onClose={() => setClassPickerOpen(false)}
        onSelect={(id) => {
          setClassId(id);
          setClassPickerOpen(false);
        }}
      />
    </ScrollView>
  );
}

function ResourceScreen({ account, config }: { account: Account; config: ScreenConfig }) {
  const endpoint = account.type === 'parent' && config.route === 'appointments' ? 'appointments' : config.route;
  const [values, setValues] = useState<Record<string, string>>({});
  const [saving, setSaving] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [showArchived, setShowArchived] = useState(false);
  const includeArchived = showArchived && ['students', 'parents'].includes(config.route);
  const resourceEndpoint = `${endpoint}${includeArchived ? '?include_archived=1' : ''}`;
  const { data, busy, error, reload } = useResource<Row[]>(resourceEndpoint);
  const canCreate = Boolean(config.fields && config.createCapability)
    && account.type === 'staff'
    && can(account.role, config.createCapability ?? '');
  const fields = config.route === 'parents' && !editingId && !can(account.role, 'parent_accounts.manage')
    ? config.fields?.filter((field) => !['username', 'password'].includes(field.key))
    : config.fields;
  const canEdit = Boolean(config.editCapability) && can(account.role, config.editCapability ?? '');
  const canArchive = Boolean(config.archiveCapability) && can(account.role, config.archiveCapability ?? '');
  const isManagedRecord = ['students', 'parents'].includes(config.route);
  const formFields = editingId && config.route === 'parents'
    ? fields?.filter((field) => !['username', 'password'].includes(field.key))
    : fields;

  function startEditing(item: Row) {
    const id = Number(item[config.route === 'students' ? 'student_id' : 'parent_id']);
    setEditingId(id);
    setValues(Object.fromEntries(
      (formFields ?? []).map((field) => [field.key, item[field.key] == null ? '' : String(item[field.key])]),
    ));
  }

  function stopEditing() {
    setEditingId(null);
    setValues({});
  }

  async function create() {
    const missing = formFields?.find((field) => !field.optional && !values[field.key]?.trim());
    if (missing) {
      notifyUser('Required field', `Please enter ${missing.label.toLowerCase()}.`);
      return;
    }
    if (config.route === 'students' && values.date_of_birth?.trim()) {
      const date = values.date_of_birth.trim();
      const parsed = new Date(`${date}T00:00:00.000Z`);
      if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || Number.isNaN(parsed.getTime()) || parsed.toISOString().slice(0, 10) !== date) {
        notifyUser('Check the date', 'Enter the date of birth as a real date in YYYY-MM-DD format.');
        return;
      }
    }
    if (config.route === 'parents') {
      const email = values.email?.trim() ?? '';
      const username = values.username?.trim() ?? '';
      const password = values.password ?? '';
      if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        notifyUser('Check the email', 'Enter a valid email address.');
        return;
      }
      if (Boolean(username) !== Boolean(password) || (password && password.length < 8)) {
        notifyUser('Check the portal account', 'Enter both a username and a password of at least 8 characters, or leave both blank.');
        return;
      }
    }
    const body: Record<string, unknown> = {};
    for (const field of formFields ?? []) {
      if (editingId !== null) {
        const value = values[field.key]?.trim() ?? '';
        body[field.key] = ['class_id', 'student_id', 'parent_id', 'class_teacher_id'].includes(field.key)
          ? (value ? Number(value) : null)
          : value || (field.optional ? null : '');
        continue;
      }
      if (!values[field.key]?.trim()) continue;
      const value = values[field.key].trim();
      body[field.key] = ['class_id', 'student_id', 'parent_id', 'class_teacher_id'].includes(field.key)
        ? Number(value)
        : value;
    }
    setSaving(true);
    try {
      await request(editingId === null ? config.route : `${config.route}/${editingId}`, {
        method: editingId === null ? 'POST' : 'PATCH',
        body,
      });
      stopEditing();
      await reload();
      notifyUser('Saved', `${config.title.replace(/s$/, '')} ${editingId === null ? 'saved' : 'updated'} successfully.`);
    } catch (cause) {
      notifyUser(editingId === null ? 'Unable to save' : 'Unable to update', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  async function setArchived(item: Row) {
    const id = Number(item[config.route === 'students' ? 'student_id' : 'parent_id']);
    const action = item.archived_at ? 'restore' : 'archive';
    try {
      await request(`${config.route}/${id}/${action}`, { method: 'POST' });
      await reload();
      notifyUser('Saved', `${config.title.replace(/s$/, '')} ${action}d.`);
    } catch (cause) {
      notifyUser(`Unable to ${action}`, cause instanceof Error ? cause.message : 'The request failed.');
    }
  }

  function confirmArchive(item: Row) {
    const action = item.archived_at ? 'restore' : 'archive';
    const label = config.route === 'students' ? 'student' : 'parent';
    confirmUser(
      `${action === 'archive' ? 'Archive' : 'Restore'} ${label}?`,
      `This ${action} can be reversed later.`,
      () => { void setArchived(item); },
      action === 'archive' ? 'Archive' : 'Restore',
    );
  }

  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner} keyboardShouldPersistTaps="handled">
      <ScreenHeading title={config.title} subtitle="Records are loaded from the school database." onRefresh={reload} />
      {isManagedRecord && canArchive ? (
        <Pressable onPress={() => setShowArchived((visible) => !visible)} style={styles.archiveFilter}>
          <Text style={styles.refreshText}>{showArchived ? 'Hide archived records' : 'Show archived records'}</Text>
        </Pressable>
      ) : null}
      {canCreate || (editingId !== null && canEdit) ? (
        <View style={styles.formCard}>
          <Text style={styles.formTitle}>{editingId === null ? config.submitLabel ?? `Add ${config.title.replace(/s$/, '').toLowerCase()}` : `Edit ${config.title.replace(/s$/, '').toLowerCase()}`}</Text>
          {formFields?.map((field) => (
            <Field key={field.key} label={field.label} value={values[field.key] ?? ''} onChange={(value) => setValues((old) => ({ ...old, [field.key]: value }))} multiline={field.multiline} />
          ))}
          <Button label={saving ? 'Saving…' : editingId === null ? 'Save' : 'Save changes'} onPress={() => { void create(); }} disabled={saving} />
          {editingId !== null ? <Button label="Cancel edit" kind="secondary" onPress={stopEditing} disabled={saving} /> : null}
        </View>
      ) : null}
      {busy ? <ActivityIndicator color={COLORS.green} style={styles.loader} /> : error ? <ErrorCard message={error} /> : null}
      {!busy && !error && !data?.length ? <EmptyCard text="No records to show." /> : null}
      {data?.map((item, index) => (
        <View key={String(item.id ?? item.account_id ?? item.user_id ?? item.student_id ?? item.parent_id ?? item.appointment_id ?? item.announcement_id ?? item.meeting_id ?? item.thread_id ?? index)} style={styles.dataCard}>
          <Text style={styles.cardTitle}>
            {displayValue(item.title ?? (item.first_name ? fullName(item) : item.activity ?? item.note ?? item.action ?? item.class_name ?? item.name ?? config.title))}
          </Text>
          {item.archived_at ? <Text style={styles.cardSecondary}>Archived</Text> : null}
          {config.columns.filter((key) => !['title', 'name'].includes(key)).map((key) => (
            <InfoRow key={key} label={key.replaceAll('_', ' ')} value={key === 'name' ? fullName(item) : item[key]} />
          ))}
          {item.first_name && item.last_name && config.route !== 'parent-accounts' ? <InfoRow label="Name" value={fullName(item)} /> : null}
          {item.body ? <Text style={styles.bodyText}>{displayValue(item.body)}</Text> : null}
          {isManagedRecord ? (
            <View style={styles.buttonRow}>
              {canEdit && !item.archived_at ? <Button label="Edit" kind="secondary" onPress={() => startEditing(item)} /> : null}
              {canArchive ? <Button label={item.archived_at ? 'Restore' : 'Archive'} kind="secondary" onPress={() => confirmArchive(item)} /> : null}
            </View>
          ) : null}
          {config.route === 'parent-accounts' && can(account.role, 'parent_accounts.manage') ? (
            <ParentAccountAction accountId={Number(item.account_id)} isActive={Number(item.is_active) === 1} onUpdated={reload} />
          ) : null}
          {config.route === 'staff-accounts' && can(account.role, 'staff.manage') ? (
            <StaffAccountAction
              accountId={Number(item.user_id)}
              role={String(item.role ?? '')}
              isActive={Number(item.is_active) === 1}
              onUpdated={reload}
            />
          ) : null}
        </View>
      ))}
    </ScrollView>
  );
}

function ParentAccountAction({ accountId, isActive, onUpdated }: {
  accountId: number;
  isActive: boolean;
  onUpdated: () => Promise<void>;
}) {
  const [saving, setSaving] = useState(false);
  const action = isActive ? 'lock' : 'activate';

  async function updateStatus() {
    setSaving(true);
    try {
      await request(`parent-accounts/${accountId}/${action}`, { method: 'POST' });
      await onUpdated();
      notifyUser('Saved', `Parent account ${isActive ? 'locked' : 'activated'}.`);
    } catch (cause) {
      notifyUser(`Unable to ${action}`, cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  return (
    <View style={styles.buttonRow}>
      <Button label={saving ? 'Saving…' : isActive ? 'Lock' : 'Activate'} kind="secondary" onPress={() => { void updateStatus(); }} disabled={saving} />
    </View>
  );
}

function StaffAccountAction({ accountId, role, isActive, onUpdated }: {
  accountId: number;
  role: string;
  isActive: boolean;
  onUpdated: () => Promise<void>;
}) {
  const [saving, setSaving] = useState(false);
  const action = isActive ? 'lock' : 'activate';

  async function updateStatus() {
    setSaving(true);
    try {
      await request(`staff-accounts/${accountId}/${action}`, { method: 'POST' });
      await onUpdated();
      notifyUser('Saved', role === 'Administrator' ? 'Administrator accounts are always active.' : `Staff account ${isActive ? 'locked' : 'activated'}.`);
    } catch (cause) {
      notifyUser(`Unable to ${action}`, cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  return (
    <View style={styles.buttonRow}>
      {role === 'Administrator'
        ? <Button label="Always Active" kind="secondary" disabled onPress={() => undefined} />
        : <Button label={saving ? 'Saving…' : isActive ? 'Lock' : 'Activate'} kind="secondary" onPress={() => { void updateStatus(); }} disabled={saving} />}
    </View>
  );
}

function ParentProfile() {
  const { data, busy, error, reload } = useResource<{ children: Row[]; profile: Row }>('me');
  const profile = data?.profile ?? {};
  const [values, setValues] = useState<Record<string, string>>({});
  const [saving, setSaving] = useState(false);
  useEffect(() => {
    if (data?.profile) {
      setValues({
        alt_phone: String(data.profile.alt_phone ?? ''),
        email: String(data.profile.email ?? ''),
        occupation: String(data.profile.occupation ?? ''),
        address: String(data.profile.address ?? ''),
        preferred_channel: String(data.profile.preferred_channel ?? 'Email'),
      });
    }
  }, [data]);

  async function save() {
    setSaving(true);
    try {
      await request('me/profile', { method: 'PATCH', body: values });
      await reload();
      notifyUser('Profile updated', 'Your contact details have been saved.');
    } catch (cause) {
      notifyUser('Unable to update profile', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }
  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner} keyboardShouldPersistTaps="handled">
      <ScreenHeading title="My profile" subtitle="Keep your contact information up to date." onRefresh={reload} />
      {busy ? <ActivityIndicator color={COLORS.green} /> : error ? <ErrorCard message={error} /> : (
        <View style={styles.formCard}>
          <Text style={styles.cardTitle}>{displayValue(profile.first_name)} {displayValue(profile.last_name)}</Text>
          <Text style={styles.cardSecondary}>Primary phone: {displayValue(profile.phone)}</Text>
          {([
            ['alt_phone', 'Alternative phone'],
            ['email', 'Email address'],
            ['occupation', 'Occupation'],
            ['address', 'Home address'],
            ['preferred_channel', 'Preferred contact (Email / Phone / SMS / WhatsApp)'],
          ] as const).map(([key, label]) => <Field key={key} label={label} value={values[key] ?? ''} onChange={(value) => setValues((old) => ({ ...old, [key]: value }))} />)}
          <Button label={saving ? 'Saving…' : 'Save profile'} onPress={() => { void save(); }} disabled={saving} />
        </View>
      )}
    </ScrollView>
  );
}

function formatUGX(value: unknown): string {
  return `UGX ${Math.round(Number(value ?? 0)).toLocaleString('en-UG')}`;
}

function FinanceScreen({ account }: { account: Account }) {
  const parent = account.type === 'parent';
  const { data, busy, error, reload } = useResource<{
    children?: Row[];
    balances?: Row[];
    charges?: Row[];
    payments?: Row[];
    messages?: Row[];
  }>(parent ? 'me/fees' : 'fees');
  const [selectedId, setSelectedId] = useState('');
  const [picker, setPicker] = useState<'student' | 'method' | null>(null);
  const [method, setMethod] = useState('Cash');
  const [chargeAmount, setChargeAmount] = useState('');
  const [paymentAmount, setPaymentAmount] = useState('');
  const [description, setDescription] = useState('');
  const [dueDate, setDueDate] = useState('');
  const [paymentDate, setPaymentDate] = useState(new Date().toISOString().slice(0, 10));
  const [reference, setReference] = useState('');
  const [messageBody, setMessageBody] = useState('');
  const [replyThreadId, setReplyThreadId] = useState(0);
  const [rejectionReason, setRejectionReason] = useState('');
  const [saving, setSaving] = useState(false);

  const children = data?.children ?? [];
  const balances = data?.balances ?? [];
  const students = parent ? children : balances;
  const selectedStudent = students.find((student) => String(student.student_id) === selectedId) ?? students[0];
  const selectedChild = parent ? selectedStudent : undefined;

  useEffect(() => {
    if (students.length && !students.some((student) => String(student.student_id) === selectedId)) {
      setSelectedId(String(students[0].student_id));
    }
  }, [selectedId, students]);

  const childCharges = (selectedChild?.charges as Row[] | undefined) ?? [];
  const childPayments = (selectedChild?.payments as Row[] | undefined) ?? [];
  const childMessages = (selectedChild?.messages as Row[] | undefined) ?? [];
  const staffCharges = data?.charges ?? [];
  const staffPayments = data?.payments ?? [];
  const staffMessages = data?.messages ?? [];
  const studentOptions = students.map((student) => ({
    id: String(student.student_id),
    label: fullName(student),
    detail: String(student.class_name ?? ''),
  }));
  const methodOptions = ['Cash', 'Bank Transfer', 'Mobile Money', 'Other'].map((item) => ({ id: item, label: item, detail: '' }));

  async function submitPaymentNotice() {
    const numericAmount = Number(paymentAmount);
    if (!selectedStudent || !Number.isInteger(numericAmount) || numericAmount < 1 || !paymentDate) {
      notifyUser('Check payment details', 'Choose a child, enter a whole UGX amount, and provide the payment date.');
      return;
    }
    if (['Bank Transfer', 'Mobile Money'].includes(method) && !reference.trim()) {
      notifyUser('Transaction reference required', 'Enter the reference for this bank or mobile money payment.');
      return;
    }
    setSaving(true);
    try {
      await request('me/fees/payments', {
        method: 'POST',
        body: {
          student_id: Number(selectedStudent.student_id),
          amount: numericAmount,
          payment_date: paymentDate,
          method,
          reference: reference.trim(),
        },
      });
      setPaymentAmount('');
      setReference('');
      await reload();
      notifyUser('Payment submitted', 'The bursar must confirm receipt before the balance changes.');
    } catch (cause) {
      notifyUser('Unable to submit payment', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  async function sendFinanceMessage(threadId = 0) {
    if (!selectedStudent || !messageBody.trim()) {
      notifyUser('Message required', 'Enter a message before sending.');
      return;
    }
    setSaving(true);
    try {
      await request('me/fees/messages', {
        method: 'POST',
        body: {
          ...(threadId > 0 ? { thread_id: threadId } : { student_id: Number(selectedStudent.student_id) }),
          body: messageBody.trim(),
        },
      });
      setMessageBody('');
      setReplyThreadId(0);
      await reload();
      notifyUser('Message sent', 'Your message has been sent to the bursar.');
    } catch (cause) {
      notifyUser('Unable to send message', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  async function addCharge() {
    const numericAmount = Number(chargeAmount);
    if (!selectedStudent || !description.trim() || !Number.isInteger(numericAmount) || numericAmount < 1) {
      notifyUser('Check fee details', 'Choose a student, enter a description, and enter a whole UGX amount.');
      return;
    }
    setSaving(true);
    try {
      await request('fees/charges', {
        method: 'POST',
        body: {
          student_id: Number(selectedStudent.student_id),
          description: description.trim(),
          amount: numericAmount,
          due_date: dueDate,
        },
      });
      setChargeAmount('');
      setDescription('');
      setDueDate('');
      await reload();
      notifyUser('Charge added', 'The fee charge was added to the student account.');
    } catch (cause) {
      notifyUser('Unable to add charge', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  async function recordPayment() {
    const numericAmount = Number(paymentAmount);
    if (!selectedStudent || !Number.isInteger(numericAmount) || numericAmount < 1 || !paymentDate) {
      notifyUser('Check payment details', 'Choose a student, whole UGX amount, and payment date.');
      return;
    }
    setSaving(true);
    try {
      const result = await request<{ receipt_number: string }>('fees/payments', {
        method: 'POST',
        body: {
          student_id: Number(selectedStudent.student_id),
          amount: numericAmount,
          payment_date: paymentDate,
          method,
          reference: reference.trim(),
        },
      });
      setPaymentAmount('');
      setReference('');
      await reload();
      notifyUser('Payment recorded', `Receipt ${result.receipt_number} was issued.`);
    } catch (cause) {
      notifyUser('Unable to record payment', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  async function updatePayment(paymentId: number, action: 'confirm' | 'reject' | 'void') {
    if (action === 'reject' && !rejectionReason.trim()) {
      notifyUser('Reason required', 'Enter a reason before rejecting a payment notice.');
      return;
    }
    setSaving(true);
    try {
      await request(`fees/payments/${paymentId}/${action}`, {
        method: 'POST',
        body: action === 'reject' ? { reason: rejectionReason.trim() } : {},
      });
      setRejectionReason('');
      await reload();
      notifyUser('Payment updated', action === 'confirm' ? 'Payment confirmed and receipt issued.' : 'Payment notice rejected.');
    } catch (cause) {
      notifyUser('Unable to update payment', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  async function replyAsBursar(threadId: number) {
    if (!messageBody.trim()) {
      notifyUser('Reply required', 'Enter a reply before sending.');
      return;
    }
    setSaving(true);
    try {
      await request('fees/messages', { method: 'POST', body: { thread_id: threadId, body: messageBody.trim() } });
      setMessageBody('');
      setReplyThreadId(0);
      await reload();
      notifyUser('Reply sent', 'Your reply has been sent to the parent.');
    } catch (cause) {
      notifyUser('Unable to reply', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }

  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner} keyboardShouldPersistTaps="handled">
      <ScreenHeading
        title={parent ? 'Fees and balance' : 'Finance'}
        subtitle={parent ? 'View your child’s account and contact the bursar.' : 'Manage UGX charges, receipts, and parent finance messages.'}
        onRefresh={reload}
      />
      {busy ? <ActivityIndicator color={COLORS.green} style={styles.loader} /> : null}
      {error ? <ErrorCard message={error} /> : null}
      {!busy && !error && !students.length ? <EmptyCard text={parent ? 'No linked children have fee accounts.' : 'No active student records are available.'} /> : null}

      {students.length ? <>
        <SelectField
          label={parent ? 'Child account' : 'Student account'}
          value={selectedStudent ? fullName(selectedStudent) : ''}
          placeholder="Choose a student"
          onPress={() => setPicker('student')}
        />

        {parent && selectedChild ? <>
          <View style={styles.shortcutGrid}>
            <View style={styles.statCard}><Text style={styles.statValue}>{formatUGX(selectedChild.total_charged)}</Text><Text style={styles.statLabel}>Total charged</Text></View>
            <View style={styles.statCard}><Text style={styles.statValue}>{formatUGX(selectedChild.total_paid)}</Text><Text style={styles.statLabel}>Received</Text></View>
            <View style={styles.statCard}><Text style={styles.statValue}>{formatUGX(selectedChild.balance)}</Text><Text style={styles.statLabel}>Remaining balance</Text></View>
          </View>
          <View style={styles.section}>
            <SectionTitle title="Charges" eyebrow="ACCOUNT STATEMENT" />
            {childCharges.length ? childCharges.map((charge) => (
              <View key={String(charge.charge_id)} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{displayValue(charge.description)}</Text>
                <InfoRow label="Amount" value={formatUGX(charge.amount)} />
                <InfoRow label="Due date" value={charge.due_date || 'Not set'} />
              </View>
            )) : <EmptyCard text="No fees have been charged for this child." />}
          </View>
          <View style={styles.section}>
            <SectionTitle title="Payments" eyebrow="RECEIPTS AND NOTICES" />
            {childPayments.length ? childPayments.map((payment) => (
              <View key={String(payment.payment_id)} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{displayValue(payment.receipt_number || payment.status)}</Text>
                <InfoRow label="Amount" value={formatUGX(payment.amount)} />
                <InfoRow label="Date / method" value={`${displayValue(payment.payment_date)} · ${displayValue(payment.method)}`} />
                <InfoRow label="Reference" value={payment.reference || payment.void_reason || '—'} />
              </View>
            )) : <EmptyCard text="No payment records yet." />}
          </View>
          <View style={styles.formCard}>
            <Text style={styles.formTitle}>Report a payment</Text>
            <Text style={styles.formHint}>This records an offline payment notice. The balance changes after the bursar confirms receipt.</Text>
            <Field label="Amount (UGX, whole shillings)" value={paymentAmount} onChange={setPaymentAmount} keyboardType="number-pad" />
            <Field label="Payment date (YYYY-MM-DD)" value={paymentDate} onChange={setPaymentDate} placeholder="YYYY-MM-DD" />
            <SelectField label="Payment method" value={method} placeholder="Choose method" onPress={() => setPicker('method')} />
            <Field label="Transaction reference (required for transfer/mobile money)" value={reference} onChange={setReference} />
            <Button label={saving ? 'Submitting…' : 'Submit payment details'} onPress={() => { void submitPaymentNotice(); }} disabled={saving} />
          </View>
          <View style={styles.formCard}>
            <Text style={styles.formTitle}>{replyThreadId ? 'Reply to the bursar' : 'Message the bursar'}</Text>
            <Field label="Finance message" value={messageBody} onChange={setMessageBody} multiline />
            {replyThreadId ? <Button label="Cancel reply" kind="secondary" onPress={() => setReplyThreadId(0)} disabled={saving} /> : null}
            <Button label={saving ? 'Sending…' : replyThreadId ? 'Send reply' : 'Send message'} onPress={() => { void sendFinanceMessage(replyThreadId); }} disabled={saving} />
          </View>
          {childMessages.length ? <View style={styles.section}>
            <SectionTitle title="Finance conversation" eyebrow="MESSAGES" />
            {childMessages.map((item) => (
              <View key={String(item.message_id)} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{item.sender_type === 'Parent' ? 'You' : 'Bursar'}</Text>
                <Text style={styles.bodyText}>{displayValue(item.body)}</Text>
                <Text style={styles.cardSecondary}>{displayValue(item.created_at)}</Text>
                {item.sender_type === 'Staff' ? <Button label="Reply to this thread" kind="secondary" onPress={() => { setReplyThreadId(Number(item.thread_id)); setMessageBody(''); }} /> : null}
              </View>
            ))}
          </View> : null}
        </> : null}

        {!parent ? <>
          <View style={styles.section}>
            <SectionTitle title="Student balances" eyebrow="UGX ACCOUNT TOTALS" />
            {balances.length ? balances.map((row) => (
              <Pressable key={String(row.student_id)} onPress={() => setSelectedId(String(row.student_id))} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{fullName(row)}</Text>
                <Text style={styles.cardSecondary}>{displayValue(row.class_name)}</Text>
                <InfoRow label="Charged" value={formatUGX(row.total_charged)} />
                <InfoRow label="Received" value={formatUGX(row.total_paid)} />
                <InfoRow label="Balance" value={formatUGX(row.balance)} />
              </Pressable>
            )) : <EmptyCard text="No balances to show." />}
          </View>
          <View style={styles.formCard}>
            <Text style={styles.formTitle}>Add a fee charge</Text>
            <Field label="Description" value={description} onChange={setDescription} />
            <Field label="Amount (UGX, whole shillings)" value={chargeAmount} onChange={setChargeAmount} keyboardType="number-pad" />
            <Field label="Due date (optional, YYYY-MM-DD)" value={dueDate} onChange={setDueDate} placeholder="YYYY-MM-DD" />
            <Button label={saving ? 'Saving…' : 'Add charge'} onPress={() => { void addCharge(); }} disabled={saving || !selectedStudent} />
          </View>
          <View style={styles.formCard}>
            <Text style={styles.formTitle}>Record a payment received</Text>
            <Field label="Amount (UGX, whole shillings)" value={paymentAmount} onChange={setPaymentAmount} keyboardType="number-pad" />
            <Field label="Payment date (YYYY-MM-DD)" value={paymentDate} onChange={setPaymentDate} placeholder="YYYY-MM-DD" />
            <SelectField label="Payment method" value={method} placeholder="Choose method" onPress={() => setPicker('method')} />
            <Field label="Transaction reference (optional)" value={reference} onChange={setReference} />
            <Button label={saving ? 'Saving…' : 'Record payment'} onPress={() => { void recordPayment(); }} disabled={saving || !selectedStudent} />
          </View>
          <View style={styles.section}>
            <SectionTitle title="Payment notices" eyebrow="BURSAR REVIEW" />
            <Field label="Reason for rejection" value={rejectionReason} onChange={setRejectionReason} />
            {staffPayments.filter((payment) => payment.status === 'Pending').length ? staffPayments.filter((payment) => payment.status === 'Pending').map((payment) => (
              <View key={String(payment.payment_id)} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{fullName(payment)}</Text>
                <InfoRow label="Amount" value={formatUGX(payment.amount)} />
                <InfoRow label="Method / reference" value={`${displayValue(payment.method)} · ${displayValue(payment.reference)}`} />
                <View style={styles.buttonRow}>
                  <View style={styles.buttonFlex}><Button label="Confirm and receipt" onPress={() => { void updatePayment(Number(payment.payment_id), 'confirm'); }} disabled={saving} /></View>
                  <View style={styles.buttonFlex}><Button label="Reject notice" kind="secondary" onPress={() => { void updatePayment(Number(payment.payment_id), 'reject'); }} disabled={saving} /></View>
                </View>
              </View>
            )) : <EmptyCard text="No payment notices are waiting for review." />}
          </View>
          <View style={styles.section}>
            <SectionTitle title="Charges and receipts" eyebrow="RECENT RECORDS" />
            {[...staffCharges].slice(0, 30).map((charge) => (
              <View key={`charge-${String(charge.charge_id)}`} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{fullName(charge)} · {displayValue(charge.description)}</Text>
                <InfoRow label="Charge" value={formatUGX(charge.amount)} />
                <InfoRow label="Status / due" value={`${displayValue(charge.status)} · ${displayValue(charge.due_date || 'Not set')}`} />
              </View>
            ))}
            {[...staffPayments].slice(0, 30).map((payment) => (
              <View key={`payment-${String(payment.payment_id)}`} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{fullName(payment)} · {displayValue(payment.receipt_number || payment.status)}</Text>
                <InfoRow label="Payment" value={formatUGX(payment.amount)} />
                <InfoRow label="Date / status" value={`${displayValue(payment.payment_date)} · ${displayValue(payment.status)}`} />
              </View>
            ))}
          </View>
          <View style={styles.section}>
            <SectionTitle title="Parent finance messages" eyebrow="CONVERSATIONS" />
            {staffMessages.length ? staffMessages.map((item) => (
              <View key={String(item.message_id)} style={styles.dataCard}>
                <Text style={styles.cardTitle}>{item.sender_type === 'Parent' ? fullName({ first_name: item.parent_first_name, last_name: item.parent_last_name }) : 'Bursar'} · {fullName({ first_name: item.student_first_name, last_name: item.student_last_name })}</Text>
                <Text style={styles.bodyText}>{displayValue(item.body)}</Text>
                <Text style={styles.cardSecondary}>{displayValue(item.created_at)} · Thread {displayValue(item.thread_id)}</Text>
                {item.sender_type === 'Parent' ? <Button label="Reply to parent" kind="secondary" onPress={() => { setReplyThreadId(Number(item.thread_id)); setMessageBody(''); }} /> : null}
              </View>
            )) : <EmptyCard text="No finance messages yet." />}
            {replyThreadId > 0 ? <View style={styles.formCard}>
              <Text style={styles.formTitle}>Reply to finance thread {replyThreadId}</Text>
              <Field label="Reply" value={messageBody} onChange={setMessageBody} multiline />
              <Button label={saving ? 'Sending…' : 'Send reply'} onPress={() => { void replyAsBursar(replyThreadId); }} disabled={saving} />
              <Button label="Cancel reply" kind="secondary" onPress={() => { setReplyThreadId(0); setMessageBody(''); }} disabled={saving} />
            </View> : null}
          </View>
        </> : null}
      </> : null}

      <OptionPicker
        visible={picker !== null}
        title={picker === 'method' ? 'Choose payment method' : parent ? 'Choose a child' : 'Choose a student'}
        options={picker === 'method' ? methodOptions : studentOptions}
        onClose={() => setPicker(null)}
        onSelect={(id) => {
          if (picker === 'method') setMethod(id);
          else setSelectedId(id);
          setPicker(null);
        }}
      />
    </ScrollView>
  );
}

function MessagesScreen({ account }: { account: Account }) {
  const endpoint = account.type === 'parent' ? 'me/messages' : 'messages';
  const { data, busy, error, reload } = useResource<Row[]>(endpoint);
  const [studentId, setStudentId] = useState('');
  const [threadId, setThreadId] = useState('');
  const [message, setMessage] = useState('');
  const [saving, setSaving] = useState(false);
  const [newConversation, setNewConversation] = useState(true);
  const parent = account.type === 'parent';
  async function send() {
    const parentId = newConversation ? studentId : threadId;
    if (!message.trim() || (parent ? !parentId.trim() : !threadId.trim())) {
      notifyUser('Missing information', parent ? 'Enter a child ID for a new message or a thread ID to reply.' : 'Enter a thread ID and reply.');
      return;
    }
    setSaving(true);
    try {
      await request(endpoint, {
        method: 'POST',
        body: parent ? (newConversation
          ? { student_id: Number(studentId), message: message.trim() }
          : { thread_id: Number(threadId), message: message.trim() })
          : { thread_id: Number(threadId), message: message.trim() },
      });
      setMessage('');
      await reload();
      notifyUser('Message sent', 'Your message has been sent to the school.');
    } catch (cause) {
      notifyUser('Unable to send', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }
  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner} keyboardShouldPersistTaps="handled">
      <ScreenHeading title="Messages" subtitle="Communicate with the school about a learner." onRefresh={reload} />
      <View style={styles.formCard}>
        <Text style={styles.formTitle}>{parent ? 'Start a conversation' : 'Reply to a conversation'}</Text>
        {parent ? <View style={styles.typeSwitch}>
          <Pressable onPress={() => setNewConversation(true)} style={[styles.typeOption, newConversation && styles.typeOptionActive]}><Text style={[styles.typeText, newConversation && styles.typeTextActive]}>New message</Text></Pressable>
          <Pressable onPress={() => setNewConversation(false)} style={[styles.typeOption, !newConversation && styles.typeOptionActive]}><Text style={[styles.typeText, !newConversation && styles.typeTextActive]}>Reply</Text></Pressable>
        </View> : null}
        <Field label={parent ? (newConversation ? 'Child student ID' : 'Conversation thread ID') : 'Conversation thread ID'} value={parent ? (newConversation ? studentId : threadId) : threadId} onChange={parent ? (newConversation ? setStudentId : setThreadId) : setThreadId} keyboardType="number-pad" />
        <Field label={parent ? 'Your message' : 'Your reply'} value={message} onChange={setMessage} multiline />
        <Button label={saving ? 'Sending…' : 'Send message'} onPress={() => { void send(); }} disabled={saving} />
        {parent ? <Text style={styles.formHint}>{newConversation ? "Find your child's student ID under My children." : 'Use the thread ID displayed with a message.'}</Text> : null}
      </View>
      {busy ? <ActivityIndicator color={COLORS.green} style={styles.loader} /> : error ? <ErrorCard message={error} /> : null}
      {data?.length ? data.map((item) => (
        <View key={String(item.message_id)} style={styles.dataCard}>
          <Text style={styles.cardTitle}>{displayValue(item.sender_type)} · {displayValue(item.student_name ?? item.student_id)}</Text>
          <Text style={styles.bodyText}>{displayValue(item.body ?? item.message)}</Text>
          <Text style={styles.cardSecondary}>{displayValue(item.created_at)} · Thread {displayValue(item.thread_id)}</Text>
        </View>
      )) : !busy && !error ? <EmptyCard text="No messages yet." /> : null}
    </ScrollView>
  );
}

function ParentLinksScreen() {
  const { data: options, busy, error, reload } = useResource<{ parents: Row[]; students: Row[] }>('parent-student-link-options');
  const [values, setValues] = useState({ parent_id: '', student_id: '', relationship: 'Parent/Guardian' });
  const [flags, setFlags] = useState({ is_primary_contact: false, can_collect: false, relationship_verified: false, receives_reports: true });
  const [saving, setSaving] = useState(false);
  const [picker, setPicker] = useState<'parent' | 'student' | null>(null);
  const parents = options?.parents ?? [];
  const students = options?.students ?? [];
  const selectedParent = parents.find((parent) => String(parent.parent_id) === values.parent_id);
  const selectedStudent = students.find((student) => String(student.student_id) === values.student_id);

  async function save() {
    if (!values.parent_id || !values.student_id || !values.relationship.trim()) {
      notifyUser('Missing information', 'Enter parent ID, student ID, and their relationship.');
      return;
    }
    setSaving(true);
    try {
      await request('parent-student-links', {
        method: 'POST',
        body: {
          parent_id: Number(values.parent_id),
          student_id: Number(values.student_id),
          relationship: values.relationship.trim(),
          ...flags,
        },
      });
      setValues((old) => ({ ...old, parent_id: '', student_id: '' }));
      await reload();
      notifyUser('Link saved', 'The parent and student relationship has been saved.');
    } catch (cause) {
      notifyUser('Unable to link records', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSaving(false);
    }
  }
  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner} keyboardShouldPersistTaps="handled">
      <ScreenHeading title="Link a parent to a student" subtitle="Choose names, then set the relationship and contact permissions." onRefresh={reload} />
      {busy ? <ActivityIndicator color={COLORS.green} style={styles.loader} /> : null}
      {error ? <ErrorCard message={error} /> : null}
      <View style={styles.formCard}>
        <SelectField label="Parent / guardian" value={selectedParent ? fullName(selectedParent) : ''} placeholder="Choose a parent" onPress={() => setPicker('parent')} disabled={busy || parents.length === 0} />
        <SelectField label="Student" value={selectedStudent ? fullName(selectedStudent) : ''} placeholder="Choose a student" onPress={() => setPicker('student')} disabled={busy || students.length === 0} />
        {options && (!parents.length || !students.length) ? <Text style={styles.formHint}>Add an active parent and student before creating a link.</Text> : null}
        <Field label="Relationship" value={values.relationship} onChange={(relationship) => setValues((old) => ({ ...old, relationship }))} />
        <ToggleRow label="Primary contact" value={flags.is_primary_contact} onChange={(is_primary_contact) => setFlags((old) => ({ ...old, is_primary_contact }))} />
        <ToggleRow label="Relationship verified" value={flags.relationship_verified} onChange={(relationship_verified) => setFlags((old) => ({ ...old, relationship_verified }))} />
        <ToggleRow label="Authorized to collect child" value={flags.can_collect} onChange={(can_collect) => setFlags((old) => ({ ...old, can_collect }))} />
        <ToggleRow label="Receives reports" value={flags.receives_reports} onChange={(receives_reports) => setFlags((old) => ({ ...old, receives_reports }))} />
        <Button label={saving ? 'Saving…' : 'Save relationship'} onPress={() => { void save(); }} disabled={saving} />
        <Text style={styles.formHint}>Your staff role must have permission for each selected contact action. Child collection requires a verified relationship.</Text>
      </View>
      <OptionPicker
        visible={picker !== null}
        title={picker === 'parent' ? 'Choose a parent / guardian' : 'Choose a student'}
        options={(picker === 'parent' ? parents : students).map((item) => ({
          id: String(picker === 'parent' ? item.parent_id : item.student_id),
          label: fullName(item),
          detail: picker === 'parent'
            ? String(item.phone ?? '')
            : [item.admission_number, item.class_name].filter(Boolean).join(' · '),
        }))}
        onClose={() => setPicker(null)}
        onSelect={(id) => {
          setValues((old) => ({ ...old, [picker === 'parent' ? 'parent_id' : 'student_id']: id }));
          setPicker(null);
        }}
      />
    </ScrollView>
  );
}

function ConsentsScreen({ account }: { account: Account }) {
  const parent = account.type === 'parent';
  const endpoint = parent ? 'me/consents' : 'consents';
  const { data, busy, error, reload } = useResource<Row[]>(endpoint);
  const [responding, setResponding] = useState<number | null>(null);

  async function respond(consentId: number, response: 'Granted' | 'Denied') {
    setResponding(consentId);
    try {
      await request(`me/consents/${consentId}`, { method: 'PATCH', body: { response } });
      await reload();
      notifyUser('Response recorded', `Consent ${response.toLowerCase()}.`);
    } catch (cause) {
      notifyUser('Unable to respond', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setResponding(null);
    }
  }
  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner}>
      <ScreenHeading title="Consents" subtitle={parent ? 'Review and respond to school permission requests.' : 'View permission requests and responses.'} onRefresh={reload} />
      {busy ? <ActivityIndicator color={COLORS.green} /> : error ? <ErrorCard message={error} /> : null}
      {data?.length ? data.map((item) => (
        <View key={String(item.consent_id)} style={styles.dataCard}>
          <Text style={styles.cardTitle}>{displayValue(item.activity)}</Text>
          <Text style={styles.cardSecondary}>{displayValue(item.student_name ?? ([item.student_first_name, item.student_last_name].filter(Boolean).join(' ') || item.student_id))}</Text>
          <InfoRow label="Response" value={item.response} />
          <InfoRow label="Response date" value={item.response_date} />
          {parent && item.response === 'Pending' ? (
            <View style={styles.buttonRow}>
              <Button label="Grant" onPress={() => { void respond(Number(item.consent_id), 'Granted'); }} disabled={responding === Number(item.consent_id)} />
              <Button label="Decline" kind="secondary" onPress={() => { void respond(Number(item.consent_id), 'Denied'); }} disabled={responding === Number(item.consent_id)} />
            </View>
          ) : null}
        </View>
      )) : !busy && !error ? <EmptyCard text="There are no consent records to show." /> : null}
    </ScrollView>
  );
}

function FeedbackScreen({ account }: { account: Account }) {
  const canReview = account.type === 'staff' && can(account.role, 'feedback.manage');
  const { data, busy, error, reload } = useResource<Row[]>(canReview ? 'feedback' : '');
  const [form, setForm] = useState({ name: account.name, phone: '', email: '', category: 'Enquiry', message: '' });
  const [sending, setSending] = useState(false);

  async function submit() {
    if (!form.name.trim() || !form.phone.trim() || !form.message.trim()) {
      notifyUser('Complete the form', 'Name, phone, and message are required.');
      return;
    }
    setSending(true);
    try {
      await request('feedback', { method: 'POST', authenticated: false, body: form });
      setForm((old) => ({ ...old, message: '' }));
      notifyUser('Thank you', 'Your message has been received by the school.');
    } catch (cause) {
      notifyUser('Unable to submit feedback', cause instanceof Error ? cause.message : 'The request failed.');
    } finally {
      setSending(false);
    }
  }
  return (
    <ScrollView style={styles.content} contentContainerStyle={styles.contentInner} keyboardShouldPersistTaps="handled">
      <ScreenHeading title="Feedback" subtitle={canReview ? 'Review school feedback and submit a message.' : 'Send an enquiry, suggestion, compliment, or complaint.'} onRefresh={canReview ? reload : undefined} />
      <View style={styles.formCard}>
        <Field label="Your name" value={form.name} onChange={(name) => setForm((old) => ({ ...old, name }))} />
        <Field label="Phone number" value={form.phone} onChange={(phone) => setForm((old) => ({ ...old, phone }))} keyboardType="phone-pad" />
        <Field label="Email (optional)" value={form.email} onChange={(email) => setForm((old) => ({ ...old, email }))} keyboardType="email-address" />
        <Field label="Category (Enquiry / Suggestion / Compliment / Complaint)" value={form.category} onChange={(category) => setForm((old) => ({ ...old, category }))} />
        <Field label="Message" value={form.message} onChange={(message) => setForm((old) => ({ ...old, message }))} multiline />
        <Button label={sending ? 'Sending…' : 'Send feedback'} onPress={() => { void submit(); }} disabled={sending} />
      </View>
      {canReview ? <><SectionTitle title="Received feedback" eyebrow="STAFF VIEW" />{busy ? <ActivityIndicator color={COLORS.green} /> : error ? <ErrorCard message={error} /> : data?.map((item) => (
        <View key={String(item.feedback_id)} style={styles.dataCard}>
          <Text style={styles.cardTitle}>{displayValue(item.category)} · {displayValue(item.name)}</Text>
          <Text style={styles.bodyText}>{displayValue(item.message)}</Text>
          <InfoRow label="Status" value={item.status} />
          <InfoRow label="Received" value={item.created_at} />
        </View>
      ))}</> : null}
    </ScrollView>
  );
}

function useResource<T>(route: string) {
  const [data, setData] = useState<T | null>(null);
  const [busy, setBusy] = useState(Boolean(route));
  const [error, setError] = useState('');
  const reload = useCallback(async () => {
    if (!route) return;
    setBusy(true);
    try {
      const result = await request<T>(route);
      setData(result);
      setError('');
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : 'Unable to load records.');
    } finally {
      setBusy(false);
    }
  }, [route]);
  useEffect(() => { void reload(); }, [reload]);
  return { data, busy, error, reload };
}

function ScreenHeading({ title, subtitle, onRefresh }: { title: string; subtitle: string; onRefresh?: () => void }) {
  return (
    <View style={styles.screenHeading}>
      <View style={styles.headingCopy}><Text style={styles.screenTitle}>{title}</Text><Text style={styles.screenSubtitle}>{subtitle}</Text></View>
      {onRefresh ? <Pressable onPress={onRefresh} style={styles.refresh}><Text style={styles.refreshText}>Refresh</Text></Pressable> : null}
    </View>
  );
}

function SectionTitle({ title, eyebrow }: { title: string; eyebrow: string }) {
  return <View style={styles.sectionTitleWrap}><Text style={styles.eyebrow}>{eyebrow}</Text><Text style={styles.sectionTitle}>{title}</Text></View>;
}

function InfoRow({ label, value }: { label: string; value: unknown }) {
  return <View style={styles.infoRow}><Text style={styles.infoLabel}>{label}</Text><Text style={styles.infoValue}>{displayValue(value)}</Text></View>;
}

function SelectField({ label, value, placeholder, onPress, disabled }: {
  label: string;
  value: string;
  placeholder: string;
  onPress: () => void;
  disabled?: boolean;
}) {
  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <Pressable onPress={onPress} disabled={disabled} style={[styles.selectInput, disabled && styles.buttonDisabled]}>
        <Text style={[styles.selectText, !value && styles.selectPlaceholder]}>{value || placeholder}</Text>
        <Text style={styles.selectChevron}>⌄</Text>
      </Pressable>
    </View>
  );
}

function OptionPicker({ visible, title, options, onClose, onSelect }: {
  visible: boolean;
  title: string;
  options: { id: string; label: string; detail: string }[];
  onClose: () => void;
  onSelect: (id: string) => void;
}) {
  const [query, setQuery] = useState('');
  useEffect(() => {
    if (visible) setQuery('');
  }, [visible]);
  const filteredOptions = options.filter((option) =>
    `${option.label} ${option.detail}`.toLowerCase().includes(query.trim().toLowerCase()),
  );

  return (
    <Modal visible={visible} transparent animationType="fade" onRequestClose={onClose}>
      <View style={styles.pickerOverlay}>
        <View style={styles.pickerCard}>
          <View style={styles.pickerHeader}>
            <Text style={styles.formTitle}>{title}</Text>
            <Pressable onPress={onClose} accessibilityRole="button" accessibilityLabel="Close picker">
              <Text style={styles.pickerClose}>×</Text>
            </Pressable>
          </View>
          <TextInput
            value={query}
            onChangeText={setQuery}
            placeholder="Search by name"
            placeholderTextColor="#94a49c"
            style={styles.input}
            autoCapitalize="words"
          />
          <ScrollView style={styles.pickerOptions} keyboardShouldPersistTaps="handled">
            {filteredOptions.map((option) => (
              <Pressable key={option.id} onPress={() => onSelect(option.id)} style={styles.pickerOption}>
                <Text style={styles.pickerOptionTitle}>{option.label}</Text>
                {option.detail ? <Text style={styles.cardSecondary}>{option.detail}</Text> : null}
              </Pressable>
            ))}
            {!filteredOptions.length ? <EmptyCard text={query ? 'No matching names.' : 'No active records available.'} /> : null}
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}

function Field({
  label, value, onChange, placeholder, secure, multiline, keyboardType,
}: {
  label: string;
  value: string;
  onChange: (value: string) => void;
  placeholder?: string;
  secure?: boolean;
  multiline?: boolean;
  keyboardType?: 'default' | 'email-address' | 'phone-pad' | 'number-pad';
}) {
  return (
    <View style={styles.fieldWrap}>
      <Text style={styles.fieldLabel}>{label}</Text>
      <TextInput
        value={value}
        onChangeText={onChange}
        placeholder={placeholder ?? label}
        placeholderTextColor="#94a49c"
        secureTextEntry={secure}
        multiline={multiline}
        keyboardType={keyboardType ?? 'default'}
        autoCapitalize={keyboardType === 'email-address' ? 'none' : 'sentences'}
        style={[styles.input, multiline && styles.multilineInput]}
        textAlignVertical={multiline ? 'top' : 'center'}
      />
    </View>
  );
}

function Button({ label, onPress, disabled, kind = 'primary' }: { label: string; onPress: () => void; disabled?: boolean; kind?: 'primary' | 'secondary' }) {
  return (
    <Pressable onPress={onPress} disabled={disabled} style={({ pressed }) => [
      styles.button,
      kind === 'secondary' && styles.buttonSecondary,
      disabled && styles.buttonDisabled,
      pressed && !disabled && styles.buttonPressed,
    ]}>
      <Text style={[styles.buttonText, kind === 'secondary' && styles.buttonSecondaryText]}>{label}</Text>
    </Pressable>
  );
}

function EmptyCard({ text }: { text: string }) {
  return <View style={styles.emptyCard}><Text style={styles.emptyIcon}>◇</Text><Text style={styles.emptyText}>{text}</Text></View>;
}

function ErrorCard({ message }: { message: string }) {
  return <View style={styles.errorCard}><Text style={styles.errorText}>{message}</Text></View>;
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: COLORS.paper },
  center: { justifyContent: 'center', alignItems: 'center' },
  header: { minHeight: 66, paddingHorizontal: 18, paddingVertical: 10, flexDirection: 'row', alignItems: 'center', backgroundColor: COLORS.white, borderBottomWidth: 1, borderBottomColor: COLORS.line },
  brandMark: { width: 42, height: 42, borderRadius: 15, backgroundColor: COLORS.green, justifyContent: 'center', alignItems: 'center' },
  brandMarkText: { color: COLORS.white, fontSize: 23, fontWeight: '800' },
  brandCopy: { flex: 1, marginLeft: 11 },
  brandTitle: { color: COLORS.ink, fontSize: 15, fontWeight: '800' },
  brandSubtitle: { color: COLORS.muted, fontSize: 11, marginTop: 2 },
  signOut: { borderWidth: 1, borderColor: COLORS.line, borderRadius: 12, paddingHorizontal: 13, paddingVertical: 8 },
  signOutText: { color: COLORS.ink, fontSize: 12, fontWeight: '700' },
  welcome: { paddingHorizontal: 20, paddingTop: 14, paddingBottom: 8 },
  welcomeName: { color: COLORS.ink, fontSize: 20, fontWeight: '800' },
  welcomeRole: { color: COLORS.muted, fontSize: 12, marginTop: 3, textTransform: 'capitalize' },
  tabBar: { flexGrow: 0, flexShrink: 0, height: 52 },
  tabs: { paddingHorizontal: 16, paddingVertical: 8, gap: 8, alignItems: 'center' },
  tab: { minHeight: 36, backgroundColor: COLORS.white, borderWidth: 1, borderColor: COLORS.line, borderRadius: 16, paddingHorizontal: 14, paddingVertical: 9, justifyContent: 'center' },
  tabSelected: { backgroundColor: COLORS.green, borderColor: COLORS.green },
  tabText: { color: COLORS.muted, fontSize: 12, fontWeight: '700' },
  tabTextSelected: { color: COLORS.white },
  content: { flex: 1 },
  contentInner: { padding: 18, paddingBottom: 38 },
  heroCard: { backgroundColor: COLORS.greenDark, borderRadius: 24, padding: 23, marginBottom: 21 },
  heroEyebrow: { color: '#bce3d0', letterSpacing: 1.5, fontSize: 10, fontWeight: '800' },
  heroTitle: { color: COLORS.white, fontSize: 25, fontWeight: '800', lineHeight: 31, marginTop: 12 },
  heroCopy: { color: '#d7ebe1', fontSize: 14, lineHeight: 21, marginTop: 8 },
  section: { marginBottom: 21 },
  sectionTitleWrap: { marginBottom: 12, marginTop: 5 },
  eyebrow: { color: COLORS.green, fontSize: 10, letterSpacing: 1.5, fontWeight: '800' },
  sectionTitle: { color: COLORS.ink, fontSize: 20, fontWeight: '800', marginTop: 4 },
  shortcutGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  shortcut: { width: '48%', minHeight: 105, backgroundColor: COLORS.white, borderRadius: 17, borderWidth: 1, borderColor: COLORS.line, padding: 14 },
  shortcutArrow: { color: COLORS.green, fontSize: 17, fontWeight: '800', alignSelf: 'flex-end' },
  shortcutLabel: { color: COLORS.ink, fontSize: 14, fontWeight: '800', marginTop: 8 },
  shortcutSub: { color: COLORS.muted, fontSize: 11, marginTop: 4 },
  statCard: { width: '48%', minHeight: 85, backgroundColor: COLORS.white, borderRadius: 17, borderWidth: 1, borderColor: COLORS.line, padding: 14, justifyContent: 'center' },
  statValue: { color: COLORS.greenDark, fontSize: 21, fontWeight: '800' },
  statLabel: { color: COLORS.muted, fontSize: 11, marginTop: 5, textTransform: 'capitalize' },
  childCard: { backgroundColor: COLORS.white, borderColor: COLORS.line, borderWidth: 1, borderRadius: 17, padding: 14, flexDirection: 'row', alignItems: 'center', marginBottom: 9 },
  avatar: { width: 42, height: 42, backgroundColor: COLORS.pale, borderRadius: 14, alignItems: 'center', justifyContent: 'center' },
  avatarText: { color: COLORS.greenDark, fontSize: 17, fontWeight: '800' },
  childText: { marginLeft: 12, flex: 1 },
  screenHeading: { flexDirection: 'row', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 17 },
  headingCopy: { flex: 1, paddingRight: 10 },
  archiveFilter: { alignSelf: 'flex-start', marginTop: -8, marginBottom: 14, paddingVertical: 7, paddingHorizontal: 11, borderRadius: 12, backgroundColor: COLORS.pale },
  screenTitle: { fontSize: 24, fontWeight: '800', color: COLORS.ink },
  screenSubtitle: { fontSize: 13, color: COLORS.muted, lineHeight: 19, marginTop: 5 },
  refresh: { borderRadius: 12, paddingVertical: 8, paddingHorizontal: 11, backgroundColor: COLORS.pale },
  refreshText: { color: COLORS.greenDark, fontWeight: '800', fontSize: 11 },
  dataCard: { backgroundColor: COLORS.white, borderWidth: 1, borderColor: COLORS.line, borderRadius: 18, padding: 16, marginBottom: 11 },
  cardTitle: { fontSize: 16, color: COLORS.ink, fontWeight: '800' },
  cardSecondary: { color: COLORS.muted, fontSize: 12, marginTop: 5, lineHeight: 18 },
  divider: { height: 1, backgroundColor: COLORS.line, marginVertical: 11 },
  infoRow: { flexDirection: 'row', justifyContent: 'space-between', gap: 15, paddingVertical: 5 },
  infoLabel: { color: COLORS.muted, fontSize: 12, textTransform: 'capitalize', flex: 1 },
  infoValue: { color: COLORS.ink, fontSize: 12, fontWeight: '700', flex: 1.2, textAlign: 'right' },
  bodyText: { fontSize: 14, lineHeight: 21, color: COLORS.ink, marginTop: 11 },
  formCard: { backgroundColor: COLORS.white, borderColor: COLORS.line, borderWidth: 1, borderRadius: 18, padding: 16, marginBottom: 17 },
  formTitle: { color: COLORS.ink, fontSize: 17, fontWeight: '800', marginBottom: 8 },
  fieldWrap: { marginTop: 10 },
  fieldLabel: { color: COLORS.ink, fontSize: 12, fontWeight: '700', marginBottom: 6 },
  attendanceStatusRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 7, marginTop: 6 },
  attendanceStatus: { borderWidth: 1, borderColor: COLORS.line, borderRadius: 12, paddingVertical: 8, paddingHorizontal: 10, backgroundColor: COLORS.white },
  attendanceStatusSelected: { backgroundColor: COLORS.green, borderColor: COLORS.green },
  attendanceStatusText: { color: COLORS.muted, fontSize: 11, fontWeight: '700' },
  attendanceStatusTextSelected: { color: COLORS.white },
  input: { minHeight: 46, borderRadius: 12, backgroundColor: '#f8faf8', borderWidth: 1, borderColor: COLORS.line, color: COLORS.ink, paddingHorizontal: 13, fontSize: 14 },
  selectInput: { minHeight: 46, borderRadius: 12, backgroundColor: '#f8faf8', borderWidth: 1, borderColor: COLORS.line, paddingHorizontal: 13, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  selectText: { flex: 1, color: COLORS.ink, fontSize: 14 },
  selectPlaceholder: { color: '#84958d' },
  selectChevron: { color: COLORS.greenDark, fontSize: 20, marginLeft: 8 },
  pickerOverlay: { flex: 1, backgroundColor: 'rgba(12, 30, 25, 0.52)', justifyContent: 'center', padding: 20 },
  pickerCard: { width: '100%', maxWidth: 520, maxHeight: '82%', alignSelf: 'center', backgroundColor: COLORS.white, borderRadius: 20, padding: 18 },
  pickerHeader: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 8 },
  pickerClose: { color: COLORS.muted, fontSize: 28, lineHeight: 30, paddingHorizontal: 6 },
  pickerOptions: { marginTop: 10, flexGrow: 0 },
  pickerOption: { paddingVertical: 12, borderBottomWidth: 1, borderBottomColor: COLORS.line },
  pickerOptionTitle: { color: COLORS.ink, fontSize: 14, fontWeight: '700' },
  multilineInput: { minHeight: 94, paddingTop: 12 },
  button: { minHeight: 46, borderRadius: 13, backgroundColor: COLORS.green, justifyContent: 'center', alignItems: 'center', paddingHorizontal: 17, marginTop: 14 },
  buttonSecondary: { backgroundColor: COLORS.pale, borderWidth: 1, borderColor: COLORS.line },
  buttonDisabled: { opacity: 0.55 },
  buttonPressed: { opacity: 0.85 },
  buttonText: { color: COLORS.white, fontSize: 14, fontWeight: '800' },
  buttonSecondaryText: { color: COLORS.greenDark },
  buttonRow: { flexDirection: 'row', gap: 10 },
  buttonFlex: { flex: 1 },
  formHint: { color: COLORS.muted, fontSize: 11, marginTop: 9, lineHeight: 17 },
  toggleRow: { minHeight: 46, borderBottomWidth: 1, borderBottomColor: COLORS.line, flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  toggleLabel: { color: COLORS.ink, fontSize: 13, fontWeight: '600' },
  toggleTrack: { width: 42, height: 24, borderRadius: 12, backgroundColor: '#cbd6cf', padding: 3, justifyContent: 'center' },
  toggleTrackOn: { backgroundColor: COLORS.green },
  toggleThumb: { width: 18, height: 18, borderRadius: 9, backgroundColor: COLORS.white },
  toggleThumbOn: { alignSelf: 'flex-end' },
  emptyCard: { backgroundColor: COLORS.white, borderColor: COLORS.line, borderWidth: 1, borderRadius: 18, padding: 20, alignItems: 'center', marginTop: 5, marginBottom: 15 },
  emptyIcon: { color: COLORS.green, fontSize: 24, fontWeight: '800' },
  emptyText: { color: COLORS.muted, textAlign: 'center', fontSize: 13, lineHeight: 20, marginTop: 6 },
  errorCard: { padding: 14, borderRadius: 13, backgroundColor: '#fdf0ef', borderWidth: 1, borderColor: '#f2d2cf', marginBottom: 13 },
  errorText: { color: COLORS.red, fontSize: 13, lineHeight: 19, marginTop: 10 },
  loader: { marginVertical: 18 },
  loginWrap: { flex: 1 },
  loginContent: { flexGrow: 1, justifyContent: 'center', padding: 22, paddingTop: 40, paddingBottom: 35 },
  loginLogo: { width: 58, height: 58, borderRadius: 20, backgroundColor: COLORS.green, justifyContent: 'center', alignItems: 'center', marginBottom: 23 },
  loginLogoText: { color: COLORS.white, fontSize: 30, fontWeight: '800' },
  loginKicker: { color: COLORS.green, letterSpacing: 1.8, fontSize: 10, fontWeight: '800' },
  loginTitle: { color: COLORS.ink, fontSize: 31, lineHeight: 38, fontWeight: '800', marginTop: 9 },
  loginDescription: { color: COLORS.muted, fontSize: 14, lineHeight: 21, marginTop: 10, marginBottom: 22 },
  loginCard: { backgroundColor: COLORS.white, borderWidth: 1, borderColor: COLORS.line, borderRadius: 22, padding: 17 },
  typeSwitch: { flexDirection: 'row', padding: 4, backgroundColor: COLORS.paper, borderRadius: 13, marginBottom: 5 },
  typeOption: { flex: 1, paddingVertical: 10, borderRadius: 10, alignItems: 'center' },
  typeOptionActive: { backgroundColor: COLORS.white, elevation: 1 },
  typeText: { color: COLORS.muted, fontSize: 11, fontWeight: '700' },
  typeTextActive: { color: COLORS.greenDark },
  loginFootnote: { color: COLORS.muted, fontSize: 11, textAlign: 'center', lineHeight: 17, marginTop: 15 },
  publicHeader: { minHeight: 48, paddingHorizontal: 20, justifyContent: 'center', backgroundColor: COLORS.white, borderBottomWidth: 1, borderBottomColor: COLORS.line },
  publicLink: { alignItems: 'center', paddingVertical: 17 },
  publicLinkText: { color: COLORS.greenDark, fontSize: 13, fontWeight: '700' },
});
