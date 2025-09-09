<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Texts - PacedLearn</title>
    
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
            background-color: #f9fafb;
        }
        
        .header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .text-list {
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .text-item {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            transition: background-color 0.2s;
        }
        
        .text-item:hover {
            background-color: #f3f4f6;
        }
        
        .text-item:last-child {
            border-bottom: none;
        }
        
        .text-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            text-decoration: none;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .text-title:hover {
            color: #3b82f6;
        }
        
        .text-meta {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .text-preview {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: #4b5563;
            line-height: 1.5;
        }
        
        .no-texts {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background-color: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 0.375rem;
            font-weight: 500;
            margin-top: 1rem;
        }
        
        .btn:hover {
            background-color: #2563eb;
        }
        
        .pagination {
            margin-top: 2rem;
            display: flex;
            justify-content: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📚 PacedLearn Texts</h1>
        <p>Select a text to start reading and studying</p>
    </div>

    <div class="text-list">
        @forelse($baseTexts as $text)
            <div class="text-item">
                <a href="{{ route('texts.show', $text) }}" class="text-title">
                    {{ $text->title }}
                </a>
                
                <div class="text-meta">
                    By {{ $text->user->name ?? 'Unknown' }} • 
                    {{ $text->created_at->format('M j, Y') }} •
                    {{ $text->textPrompts()->count() }} prompts
                </div>
                
                <div class="text-preview">
                    {{ Str::limit($text->content, 150) }}
                </div>
            </div>
        @empty
            <div class="no-texts">
                <h3>No texts found</h3>
                <p>Start by adding some content to study with spaced repetition.</p>
                <a href="#" class="btn">Add Text</a>
            </div>
        @endforelse
    </div>

    @if($baseTexts->hasPages())
        <div class="pagination">
            {{ $baseTexts->links() }}
        </div>
    @endif
</body>
</html>
