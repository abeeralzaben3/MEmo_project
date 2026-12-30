$ErrorActionPreference='Stop'
$out=Join-Path (Get-Location) 'presentations'
New-Item -ItemType Directory -Force $out | Out-Null
$pp=New-Object -ComObject PowerPoint.Application
$pp.Visible=-1
$deck=$pp.Presentations.Add()
$deck.PageSetup.SlideWidth=960
$deck.PageSetup.SlideHeight=540
function ColorValue($hex) {
    $r=[Convert]::ToInt32($hex.Substring(0,2),16)
    $g=[Convert]::ToInt32($hex.Substring(2,2),16)
    $b=[Convert]::ToInt32($hex.Substring(4,2),16)
    return ($r + 256*$g + 65536*$b)
}
function Box($s,$x,$y,$w,$h,$color) {
    $q=$s.Shapes.AddShape(5,$x,$y,$w,$h)
    $q.Fill.ForeColor.RGB=ColorValue $color
    $q.Line.Visible=0
    return $q
}
function Label($s,$value,$x,$y,$w,$h,$size,$color,$bold) {
    $q=$s.Shapes.AddTextbox(1,$x,$y,$w,$h)
    $q.TextFrame.MarginLeft=0
    $q.TextFrame.MarginRight=0
    $q.TextFrame.MarginTop=0
    $q.TextFrame.MarginBottom=0
    $q.TextFrame.WordWrap=-1
    $q.TextFrame.TextRange.Text=$value
    $q.TextFrame.TextRange.Font.Name='Aptos'
    $q.TextFrame.TextRange.Font.Size=$size
    $q.TextFrame.TextRange.Font.Color.RGB=ColorValue $color
    if($bold){$q.TextFrame.TextRange.Font.Bold=-1}
    return $q
}
function Picture($s,$file,$x,$y,$w,$h) {
    $path=Join-Path (Get-Location) ('public/images/'+$file)
    if(!(Test-Path $path)){return}
    $q=$s.Shapes.AddPicture($path,0,-1,$x,$y,-1,-1)
    $q.LockAspectRatio=-1
    $ratio=[Math]::Min($w/$q.Width,$h/$q.Height)
    $q.Width=$q.Width*$ratio
    $q.Left=$x+($w-$q.Width)/2
    $q.Top=$y+($h-$q.Height)/2
}
function SlideBase($n,$section,$dark) {
    $s=$deck.Slides.Add($deck.Slides.Count+1,12)
    $s.FollowMasterBackground=0
    $s.Background.Fill.Solid()
    $bg=if($dark){'32134F'}else{'F8F4FF'}
    $s.Background.Fill.ForeColor.RGB=ColorValue $bg
    $ink=if($dark){'E5D2FF'}else{'694493'}
    $null=Label $s 'memo.' 46 24 110 32 22 $ink $true
    $null=Label $s $section.ToUpper() 165 32 580 22 10 $ink $true
    $null=Label $s ('MEMO   /   '+$n.ToString('00')) 820 505 110 20 10 $ink $true
    $s.SlideShowTransition.EntryEffect=1793
    $s.SlideShowTransition.Duration=0.55
    return $s
}
function Heading($s,$title,$sub) {
    $q=Label $s $title 48 80 860 66 36 '39135F' $true
    $null=Label $s $sub 50 151 850 55 18 '654F7B' $false
    try {$null=$s.TimeLine.MainSequence.AddEffect($q,10,0,2)} catch {}
}
function Cards($s,$items) {
    $count=$items.Count
    $gap=16
    $w=(864-($count-1)*$gap)/$count
    $i=0
    foreach($item in $items){
        $x=48+$i*($w+$gap)
        $colors=@('E9D9FF','DCEBFF','D5F4E8','FFE8CA')
        $null=Box $s $x 220 $w 220 $colors[$i % 4]
        $q=Label $s $item[0] ($x+18) 242 ($w-36) 42 23 '39135F' $true
        $null=Label $s $item[1] ($x+18) 298 ($w-36) 124 17 '51376B' $false
        try {$null=$s.TimeLine.MainSequence.AddEffect($q,10,0,3)} catch {}
        $i++
    }
}
function Feature($n,$section,$title,$sub,$file,$points) {
    $s=SlideBase $n $section $false
    $null=Label $s $title 48 90 460 95 34 '39135F' $true
    $null=Label $s $sub 50 183 435 82 18 '654F7B' $false
    $y=277
    foreach($point in $points){
        $null=Box $s 50 $y 8 32 '8B45D6'
        $null=Label $s $point 69 ($y+2) 415 42 16 '51376B' $true
        $y+=52
    }
    $null=Box $s 520 92 392 365 'E9DFFF'
    Picture $s $file 528 100 376 349
}
try {
    $s=SlideBase 1 'Learning, connected' $true
    $null=Label $s 'Learning,' 48 130 440 65 46 'FFFFFF' $true
    $null=Label $s 'connected.' 48 192 440 70 46 'D8ACFF' $true
    $null=Label $s 'A shared space for children, families and specialists.' 50 285 405 85 21 'E5D2FF' $false
    Picture $s 'memo-hero.png' 470 70 450 400
    $s=SlideBase 2 'The challenge' $false
    Heading $s 'Learning needs a shared view' 'Families and specialists need a clear picture of what happens between sessions.'
    Cards $s @(@('Scattered plans','Activities, goals and session updates can live in different places.'),@('Limited visibility','Families need to understand what their child is working on.'),@('Manual follow-up','Specialists need time to review results and prepare reports.'))
    $s=SlideBase 3 'The solution' $false
    Heading $s 'Meet MEMO' 'One platform connects the learning plan, daily practice and specialist feedback.'
    Picture $s 'memo-family.png' 240 205 480 285
    $s=SlideBase 4 'Platform roles' $false
    Heading $s 'Four roles, one workflow' 'Each workspace supports a different part of the learning journey.'
    Cards $s @(@('Child','Practice assigned activities and see progress.'),@('Parent','Manage the family view and request sessions.'),@('Specialist','Assign activities, review results and write reports.'),@('Admin','Review specialist accounts and approval requests.'))
    Feature 5 'Child workspace' 'A dashboard built for children' 'A friendly overview keeps daily progress and upcoming sessions easy to find.' 'family-space-child.png' @('Daily progress and achievements','My Tasks and Learning','Sessions and progress history')
    Feature 6 'Learning' 'Practice through activities' 'Children open assigned activities and return to their learning plan.' 'learning/memory.png' @('Picture matching and memory','Number and shape activities','Results linked to the child’s task')
    Feature 7 'Specialist workspace' 'Plan, review, follow up' 'Specialists manage their children, activities, sessions and reports.' 'memo-guide.png' @('Review family link requests','Send activity assignments for approval','Review results and prepare reports')
    Feature 8 'Family workspace' 'Families stay involved' 'Parents can follow their child’s plan and request a specialist or a session.' 'family-space-parent.png' @('Choose a specialist','Request an available time','Follow the child’s progress')
    $s=SlideBase 9 'Admin workflow' $false
    Heading $s 'Approval connects the roles' 'A child–specialist link becomes active after the required review.'
    Cards $s @(@('01  Request','Parent requests a link with a specialist.'),@('02  Accept','Specialist accepts the family request.'),@('03  Review','Admin approves or rejects the link.'),@('04  Connect','Approved link appears in the child’s records.'))
    Feature 10 'Video sessions' 'Meet in a session' 'A parent requests a time from the specialist’s availability. The specialist responds.' 'how-session.png' @('Choose an available time','Accept or decline the request','Join the confirmed session')
    Feature 11 'AI assistance' 'Reports with human review' 'AI can help draft a report using available session and activity results.' 'how-report.png' @('Generate a draft from recorded data','Specialist reads and edits the draft','Send the reviewed report')
    Feature 12 'Progress' 'Make progress visible' 'The child’s progress view brings activity completion and achievements together.' 'child-fluent/medal.png' @('Track completed activities','Review results over time','Celebrate earned achievements')
    $s=SlideBase 13 'User journey' $false
    Heading $s 'From request to feedback' 'Walk through a typical learning cycle.'
    Cards $s @(@('01  Connect','Family and specialist complete the link approval flow.'),@('02  Assign','Specialist selects an activity and child. Admin reviews.'),@('03  Practice','Child opens the approved activity and completes it.'),@('04  Review','Specialist reviews recorded results and prepares feedback.'))
    $s=SlideBase 14 'Future direction' $false
    Heading $s 'Where MEMO can grow' 'Potential next steps for the platform.'
    Cards $s @(@('More activities','Expand the library across learning goals and levels.'),@('Richer insights','Explore clearer trends from consistently recorded results.'),@('Accessibility','Continue testing navigation and readability with families.'))
    $s=SlideBase 15 'Q&A' $true
    $null=Label $s 'Thank you.' 48 145 500 90 52 'FFFFFF' $true
    $null=Label $s 'Questions?' 50 240 440 70 35 'D8ACFF' $true
    Picture $s 'memo-hero.png' 490 85 420 370
    $target=Join-Path $out 'MEMO_Interactive.pptx'
    $deck.SaveAs($target,24)
    Write-Output $target
} finally {
    $deck.Close()
    $pp.Quit()
}
